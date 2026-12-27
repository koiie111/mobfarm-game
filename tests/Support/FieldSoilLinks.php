<?php
trait FieldSoilLinks
{
    /** Читаем настоящую ссылку магазина; bulk-токен получаем из PRG выбора. */
    protected function fieldSoilLink(bool $cellar, string $action, int $soil): string
    {
        $route=$cellar?'mycellar':'myfarm'; $s=$cellar?'2':'';
        $bulk=$action==='soil_all'.$s;
        if ($bulk) {
            $before=self::db()->query("SELECT id,last_soil$s FROM kolhoz_user")->fetch_all(MYSQLI_ASSOC);
            $this->dbExec("UPDATE kolhoz_user SET last_soil$s=0");
        }
        try { $body=$this->get('?'.$route.'&'.$action,false)['body']; }
        finally {
            if ($bulk) foreach ($before as $row) $this->dbExec("UPDATE kolhoz_user SET last_soil$s=? WHERE id=?",[$row['last_soil'.$s],$row['id']]);
        }
        preg_match('~href=[\'"]('.preg_quote('?'.$route.'&'.$action.'&select='.$soil,'~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~',$body,$m);
        self::assertNotEmpty($m,'Магазин должен выдавать scoped nonce: '.$action);
        if (!$bulk) return $m[1];
        $curl=curl_init(TEST_BASE.'/'.$m[1]);
        curl_setopt_array($curl,[CURLOPT_COOKIEFILE=>$this->jar(),CURLOPT_COOKIEJAR=>$this->jar(),CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_TIMEOUT=>15]);
        $raw=curl_exec($curl); $code=curl_getinfo($curl,CURLINFO_HTTP_CODE); unset($curl);
        self::assertSame(302,$code);
        self::assertIsString($raw);
        preg_match('/^Location:\s*(\S+)/mi',$raw,$location);
        self::assertNotEmpty($location);
        return $location[1];
    }
}
