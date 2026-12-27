<?php
declare(strict_types=1);

final class GameArtworkTest extends HttpTestCase
{
    public function testGameArtworkIsServedAsImages(): void
    {
        self::resetDb();
        $paths = [];
        foreach (['plant'=>'plants', 'plant2'=>'recipes', 'works'=>'works', 'fish'=>'fish'] as $table=>$folder) {
            foreach (self::db()->query("SELECT id FROM kolhoz_$table") as $row) {
                $paths["images/$folder/{$row['id']}.png"] = $table === 'plant' ? null : [48, 48];
            }
        }
        foreach (self::db()->query('SELECT img FROM kolhoz_smiles') as $row) {
            self::assertMatchesRegularExpression('/^[a-zA-Z0-9_-]+\.(?:png|gif|jpe?g|webp)$/iD', $row['img']);
            $paths['images/smiles/'.$row['img']] = null;
        }
        foreach (range(1, 6) as $level) {
            $paths["images/houses/$level.jpg"] = [125, 74];
            $paths["images/mypet/$level.png"] = [72, 72];
        }
        foreach (range(1, 14) as $phone) $paths["images/tel/$phone.png"] = [80, 80];
        foreach (range(1, 35) as $id) {
            foreach (['female','male','female_off','male_off'] as $variant) {
                $paths["images/iconka/{$id}_$variant.png"] = null;
            }
        }
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__.'/../../inc')) as $file) {
            if ($file->getExtension() !== 'php' || str_starts_with($file->getFilename(), 'config')) continue;
            $source = file_get_contents($file->getPathname());
            preg_match_all('~(?:src|href)=["\']/?((?:images?|img|zver)/[a-zA-Z0-9_./-]+\.(?:png|jpe?g|gif))["\']~i', $source, $matches);
            foreach ($matches[1] as $path) $paths[$path] ??= null;
        }
        foreach ($paths as $path=>$size) {
            $response = $this->get($path, false);
            self::assertSame(200, $response['code'], $path);
            $info = getimagesizefromstring($response['body']);
            self::assertNotFalse($info, $path);
            if ($size !== null) self::assertSame($size, [$info[0], $info[1]], $path);
        }
    }
}
