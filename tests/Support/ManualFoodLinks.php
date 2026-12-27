<?php
trait ManualFoodLinks
{
    protected function foodLink(string $route, ?int $ground = null, ?int $stock = null): string
    {
        $page = '?'.$route;
        if ($ground === null) {
            $prefix = $page.($route === 'mytreefarm' ? '&ydob_all' : '&food_all');
        } else {
            $page .= '&food='.$ground;
            $prefix = $page.'&select='.$stock;
        }
        $body = $this->get($page)['body'];
        preg_match('~href=[\'"]('.preg_quote($prefix, '~').'&t=[a-f0-9]{64}&once=[a-f0-9]{64})[\'"]~', $body, $match);
        self::assertNotEmpty($match, 'Ожидалась ссылка кормления '.$prefix);
        return $match[1];
    }
}
