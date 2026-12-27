<?php

final class UploadCompatibilityTest extends HttpTestCase
{
    public function testPngUploadDoesNotEmitGdDeprecation(): void
    {
        self::resetDb();
        $this->loginAs('t_mid');
        $path='images/avatars/' . (int)$this->user('t_mid')['id'] . '.png';
        $before=is_file($path) ? file_get_contents($path) : null;
        $tmp=tempnam(sys_get_temp_dir(), 'upload_');
        file_put_contents($tmp, file_get_contents('images/icons/accept.png'));
        $logPath=getenv('PHP_TEST_ERROR_LOG');
        if ($logPath !== false) {
            $this->assertFileExists($logPath);
            $offset=filesize($logPath);
        }
        try {
            $ch=curl_init(TEST_BASE . '/?AvatarUpload');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_COOKIEJAR => $this->jar(),
                CURLOPT_COOKIEFILE => $this->jar(),
                CURLOPT_REFERER => TEST_BASE . '/',
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => ['t' => $this->csrfToken(), 'file' => new CURLFile($tmp, 'image/png', 'avatar.png')],
            ]);
            $body=curl_exec($ch);
            $this->assertNotFalse($body);
            $this->assertSame(200, curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
            $this->assertFileExists($path);
            $this->assertStringContainsString('Фотография загружена', (string)$body);
            if ($logPath !== false) {
                clearstatcache(true, $logPath);
                $tail=file_get_contents($logPath, false, null, $offset);
                $this->assertNotFalse($tail);
                $this->assertStringNotContainsString('imagedestroy()', $tail);
            }
        } finally {
            unlink($tmp);
            if ($before === null) {
                if (is_file($path)) unlink($path);
            } else file_put_contents($path, $before);
        }
    }
}
