<?php
namespace DoubleExperienceHarness;

function db_querll(string $sql): bool
{
    $GLOBALS['doubleTickQueries'][] = $sql;
    return true;
}

$source=file_get_contents(__DIR__.'/../../inc/tick/double_experience.php');
eval('declare(strict_types=1); namespace DoubleExperienceHarness; ?>'.str_replace('declare(strict_types=1);','',$source));

final class DoubleExperienceTickTest extends \PHPUnit\Framework\TestCase
{
    public function testExistingDayControlsBonusWithoutWriting(): void
    {
        $GLOBALS['doubleTickQueries']=[];
        $ku=['id'=>3,'expdouble'=>date('D')];
        self::assertTrue(tick_double_experience($ku));
        $ku['expdouble']=date('D')==='Mon' ? 'Tue' : 'Mon';
        self::assertFalse(tick_double_experience($ku));
        self::assertSame([],$GLOBALS['doubleTickQueries']);
    }

    public function testMissingDayIsAssignedAndPersisted(): void
    {
        $GLOBALS['doubleTickQueries']=[];
        $ku=['id'=>3,'expdouble'=>null];
        $active=tick_double_experience($ku);
        self::assertContains($ku['expdouble'],['Mon','Tue','Wed','Thu','Fri','Sat','Sun']);
        self::assertSame($ku['expdouble']===date('D'),$active);
        self::assertCount(1,$GLOBALS['doubleTickQueries']);
        self::assertStringContainsString("`id` = '3'",$GLOBALS['doubleTickQueries'][0]);
    }
}
