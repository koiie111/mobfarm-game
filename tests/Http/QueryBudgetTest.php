<?php
// Бюджеты SQL-запросов (F-07): число запросов на страницу не должно превышать tests/budgets.json.
// После задач, уменьшивших число запросов, бюджет снижают (make queries показывает текущее значение).

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('budget')]
final class QueryBudgetTest extends HttpTestCase
{
    public static function budgets(): array
    {
        $data = json_decode((string)file_get_contents(__DIR__ . '/../budgets.json'), true, 512, JSON_THROW_ON_ERROR);
        $out = [];
        foreach ($data['budgets'] as $key => $max) {
            $out[$key] = [$key, (int)$max];
        }
        return $out;
    }

    /** «Тик» садовника у t_mid меняет состояние, поэтому перед каждой страницей — чистая фикстура. */
    protected function setUp(): void
    {
        self::resetDb();
    }

    #[DataProvider('budgets')]
    public function testWithinBudget(string $key, int $max): void
    {
        [$nick, $route] = explode(':', $key, 2);
        $this->loginAs($nick);
        $queries = (new QueryCounter())->capture(fn() => $this->get('?' . $route));
        $this->assertSame(200, $this->last['code'], $key);
        $n = count($queries);
        $this->assertGreaterThan(0, $n, "$key: general_log пуст");
        $this->assertLessThanOrEqual($max, $n, "$key: $n запросов при бюджете $max");
    }
}
