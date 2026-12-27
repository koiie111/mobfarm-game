<?php
declare(strict_types=1);
// Читает подготовленный JSON с исходниками и предупреждениями; результат — JSON.
require __DIR__ . '/../vendor/autoload.php';
use PhpParser\Node;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitorAbstract;
use PhpParser\ParserFactory;

final class AuditVariables extends NodeVisitorAbstract
{
    public array $stack = [];
    public array $found = [];
    public function __construct(private string $source) {}
    public function enterNode(Node $node): ?Node
    {
        $this->stack[] = $node;
        if ($node instanceof Node\Expr\Variable && is_string($node->name)) {
            $scope = $node;
            foreach (array_reverse($this->stack) as $parent) {
                if ($parent instanceof Node\Stmt || $parent instanceof Node\Expr\Assign || $parent instanceof Node\Expr\FuncCall) {
                    $scope = $parent;
                    break;
                }
            }
            $start = $scope->getStartFilePos(); $end = $scope->getEndFilePos();
            $this->found[$node->getStartLine()][$node->name][] = substr($this->source, $start, $end-$start+1);
        }
        return null;
    }
    public function leaveNode(Node $node): ?Node { array_pop($this->stack); return null; }
}
$input = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
$parser=(new ParserFactory())->createForNewestSupportedVersion();
$out=[];
foreach ($input as $path=>$versions) {
    foreach ($versions as $version=>$source) {
        try {
            $ast=$parser->parse($source); $visitor=new AuditVariables($source); $traverser=new NodeTraverser();
            $traverser->addVisitor($visitor); $traverser->traverse($ast ?? []);
            $out[$path][$version]=['nodes'=>$visitor->found];
        } catch (Throwable $e) { $out[$path][$version]=['error'=>get_class($e)]; }
    }
}
file_put_contents($argv[2],json_encode($out, JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR));
