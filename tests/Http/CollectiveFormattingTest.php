<?php

final class CollectiveFormattingTest extends HttpTestCase
{
    protected function setUp(): void
    {
        self::resetDb();
        $this->setUser('t_mid',['gardener'=>0,'trofim'=>0,'workman'=>0]);
        $this->loginAs('t_mid');
        $this->dbExec('DELETE FROM kolhoz_collective_user WHERE id_user=3');
        $this->dbExec('INSERT INTO kolhoz_collective_user (id_user,id_collective,status) VALUES (3,1,1)');
        $this->dbExec('DELETE FROM kolhoz_collective_chat WHERE id_collective=1');
    }

    public function testStylesAndUnclosedTagsStayInsideTheirMessage(): void
    {
        $path='?collective=1&selsovet&write=yes&add=ok';
        $bad='[color=red][size=32][b]FIRST_MARKER[/b][/size][/color] [size=9999]TOOBIG[/size] [color=red;position:fixed]BADSTYLE[/color] [gradient=red,blue]GRAD[/gradient] [color=blue]UNCLOSED';
        self::assertSame(200,$this->post($path,['msg'=>$bad],false)['code']);
        self::assertSame(200,$this->post($path,['msg'=>'NEXT_MARKER'],false)['code']);
        $response=$this->get('?collective=1&selsovet',false);
        self::assertSame(200,$response['code']);
        $doc=new DOMDocument(); $previous=libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8">'.$response['body']);
        libxml_clear_errors(); libxml_use_internal_errors($previous); $xpath=new DOMXPath($doc);
        $first=$xpath->query('//p[contains(.,"FIRST_MARKER")]');
        $next=$xpath->query('//p[contains(.,"NEXT_MARKER")]');
        self::assertSame(1,$first->length);
        self::assertSame(1,$next->length);
        self::assertSame(1,$xpath->query('.//span[@style="color:red"]',$first->item(0))->length);
        self::assertSame(1,$xpath->query('.//span[@style="font-size:32px;"]',$first->item(0))->length);
        self::assertStringContainsString('[size=9999]TOOBIG[/size]',$first->item(0)->textContent);
        self::assertStringContainsString('[color=red;position:fixed]BADSTYLE[/color]',$first->item(0)->textContent);
        self::assertStringContainsString('[gradient=red,blue]GRAD[/gradient]',$first->item(0)->textContent);
        self::assertStringContainsString('[color=blue]UNCLOSED',$first->item(0)->textContent);
        self::assertSame(0,$xpath->query('ancestor::*[@style]',$next->item(0))->length);
        self::assertSame(0,$xpath->query('.//*[@style]',$next->item(0))->length);
        self::assertSame(0,$xpath->query('//span[contains(@style,"position") or contains(@style,"9999")]')->length);
    }
}
