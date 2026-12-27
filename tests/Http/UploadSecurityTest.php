<?php

// Загрузка изображений не должна сохранять исполняемые данные из исходного файла.
final class UploadSecurityTest extends HttpTestCase
{
    public function testAvatarRejectsNonImagesDisguisedAsPng(): void
    {
        $this->loginAs('t_mid');
        $dest = 'images/avatars/' . (int)$this->user('t_mid')['id'] . '.png';
        $before = is_file($dest) ? file_get_contents($dest) : null;
        try {
            foreach (['<?php echo "unsafe"; ?>', '<svg xmlns="http://www.w3.org/2000/svg"></svg>', '<html>unsafe</html>'] as $bytes) {
                $body = $this->uploadAvatar($bytes, 'avatar.png');
                $this->assertSame($before, is_file($dest) ? file_get_contents($dest) : null);
                $this->assertStringContainsString('Не удалось сохранить картинку', $body);
            }
        } finally {
            $this->restoreImage($dest, $before);
        }
    }

    public function testAvatarStripsPhpAppendedToPng(): void
    {
        $this->loginAs('t_mid');
        $dest = 'images/avatars/' . (int)$this->user('t_mid')['id'] . '.png';
        $before = is_file($dest) ? file_get_contents($dest) : null;
        $png = file_get_contents('images/icons/accept.png');
        try {
            $this->uploadAvatar($png . '<?php echo "unsafe"; ?>', 'avatar.png');
            $this->assertFileExists($dest);
            $this->assertStringNotContainsString('<?php', file_get_contents($dest));
        } finally {
            $this->restoreImage($dest, $before);
        }
    }

    public function testReplacingAvatarChangesUrlsOnUploadAndProfile(): void
    {
        $this->loginAs('t_mid');
        $dest = 'images/avatars/3.png';
        $before = is_file($dest) ? file_get_contents($dest) : null;
        try {
            $first = $this->uploadAvatar(file_get_contents('images/icons/accept.png'), 'first.png');
            $this->assertMatchesRegularExpression('~images/avatars/3\\.png\\?v=[a-f0-9]+~', $first);
            preg_match('~images/avatars/3\\.png\\?v=([a-f0-9]+)~', $first, $match);
            $firstVersion = $match[1];
            $second = $this->uploadAvatar(file_get_contents('images/icons/cross.png'), 'second.png');
            preg_match('~images/avatars/3\\.png\\?v=([a-f0-9]+)~', $second, $match);
            $this->assertArrayHasKey(1, $match);
            $this->assertNotSame($firstVersion, $match[1]);
            $profile = $this->get('?user=3', false)['body'];
            $this->assertStringContainsString('images/avatars/3.png?v=' . $match[1], $profile);
        } finally {
            $this->restoreImage($dest, $before);
        }
    }

    public function testPhpInImagesCannotRun(): void
    {
        $path = 'images/upload-security-probe.php';
        file_put_contents($path, '<?php echo "unsafe";');
        try {
            $response = $this->get($path);
            $this->assertContains($response['code'], [403, 404]);
            $this->assertStringNotContainsString('unsafe', $response['body']);
        } finally {
            unlink($path);
        }
    }

    public function testAdminIconUploadStripsPhpPayload(): void
    {
        $this->loginAs('t_admin');
        $id = (int)$this->user('t_mid')['id'];
        $dest = 'images/icons/' . $id . '.png';
        $before = is_file($dest) ? file_get_contents($dest) : null;
        try {
            $png = file_get_contents('images/icons/accept.png');
            $body = $this->upload($png . '<?php echo "unsafe"; ?>', 'icon.png', '?admin=iconupload&editicon=' . $id);
            $this->assertFileExists($dest, substr(strip_tags($body), 0, 500));
            $this->assertStringNotContainsString('<?php', file_get_contents($dest));
        } finally {
            $this->restoreImage($dest, $before);
        }
    }

    public function testSmileGifKeepsFramesAndRejectsPhpTag(): void
    {
        $this->loginAs('t_admin');
        $gif = file_get_contents('images/smiles/Moder1.gif');
        $before = (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_smiles');
        $fields = ['submited' => '1', 'name' => 'Проверка загрузки'];
        $this->upload($gif . '<?php echo "unsafe"; ?>', 'smile.gif', '?smiles&add', $fields, 'image/gif');
        $this->assertSame($before, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_smiles'));

        $this->upload($gif, 'smile.gif', '?smiles&add', $fields, 'image/gif');
        $this->assertSame($before + 1, (int)$this->dbValue('SELECT COUNT(*) FROM kolhoz_smiles'));
        $row = self::db()->query('SELECT id, img FROM kolhoz_smiles ORDER BY id DESC LIMIT 1')->fetch_assoc();
        $path = 'images/smiles/' . $row['img'];
        try {
            $this->assertSame($gif, file_get_contents($path));
        } finally {
            unlink($path);
            $this->dbExec('DELETE FROM kolhoz_smiles WHERE id = ?', [$row['id']]);
        }
    }

    private function uploadAvatar(string $bytes, string $name): string
    {
        return $this->upload($bytes, $name, '?AvatarUpload');
    }

    private function upload(string $bytes, string $name, string $path, array $fields = [], string $mime = 'image/png'): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'upload_');
        file_put_contents($tmp, $bytes);
        try {
            $ch = curl_init(TEST_BASE . '/' . $path);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_COOKIEJAR => $this->jar(),
                CURLOPT_COOKIEFILE => $this->jar(),
                CURLOPT_REFERER => TEST_BASE . '/',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => array_merge([
                    't' => $this->csrfToken(),
                    'file' => new CURLFile($tmp, $mime, $name),
                    'ok' => 'Загрузить',
                ], $fields),
            ]);
            $body = curl_exec($ch);
            $this->assertNotFalse($body);
            $this->assertLessThan(500, curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
            return (string)$body;
        } finally {
            unlink($tmp);
        }
    }

    private function restoreImage(string $path, ?string $before): void
    {
        if ($before === null) {
            if (is_file($path)) unlink($path);
        } else {
            file_put_contents($path, $before);
        }
    }
}
