<?php
declare(strict_types=1);
require_once __DIR__.'/../lib/Seed/SeedManifest.php';
if ($argc===2 && $argv[1]==='--help') {
    echo "Usage: php bin/seed-disposable.php [--fixture|--help]\nJSON manifest on STDIN; default: validate only, no connection.\n--fixture creates only its own fresh SQLite :memory: demonstration.\nNo files, DSN, configuration, production models or real database access.\nContract and limitations: docs/evidencias/seed-disposable.md\n";
    exit(0);
}
if ($argc>2 || ($argc===2 && $argv[1]!=='--fixture')) { fwrite(STDERR,"{\"error\":\"invalid_option\"}\n"); exit(2); }
try {
    $input=stream_get_contents(STDIN,1048577);
    if ($input===false || strlen($input)>1048576) throw new InvalidArgumentException('invalid_manifest');
    $manifest=SeedManifest::parse($input);
    $status='valid';
    if ($argc===2) { require_once __DIR__.'/../lib/Seed/IdempotentSeeder.php'; $status=IdempotentSeeder::fixture()->apply($manifest); }
    echo json_encode(['status'=>$status],JSON_THROW_ON_ERROR)."\n";
} catch (Throwable $e) {
    $code=$e instanceof InvalidArgumentException?'invalid_manifest':'fixture_conflict';
    fwrite(STDERR,json_encode(['error'=>$code])."\n"); exit(2);
}
