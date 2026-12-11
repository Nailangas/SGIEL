<?php
declare(strict_types=1);
require_once __DIR__ . '/../services/ConsultantOllama.php';
$n = 0;
function verify(bool $ok, string $message): void { global $n; $n++; if (!$ok) throw new RuntimeException($message); }
function fails(callable $fn, string $message): void { try { $fn(); } catch (RuntimeException|InvalidArgumentException $e) { verify(!str_contains($e->getMessage(), 'SECRET'), $message); return; } verify(false, $message); }
$options = [];
$fake = function(array $request) use (&$options): array { $options = $request; return ['status'=>200,'body'=>json_encode(['response'=>'{"kind":"data"}']), 'error'=>'']; };
$client = new ConsultantOllama('llama3.1:8b', 9, $fake);
verify($client->infer('consulta') === ['kind'=>'data'], 'decoded object');
verify($options['url'] === 'http://127.0.0.1:11434/api/generate' && $options['follow_redirects'] === false && $options['protocols'] === 'http', 'isolated endpoint');
verify($options['timeout'] === 9 && $options['connect_timeout'] <= 5 && $options['max_response_bytes'] === 65536, 'bounds');
$p = json_decode($options['body'], true);
verify($p['model'] === 'llama3.1:8b' && $p['prompt'] === 'consulta' && $p['stream'] === false && $p['options']['temperature'] === 0 && $p['options']['num_ctx'] === 4096, 'payload');
$schema = $p['format'];
verify(is_array($schema) && $schema['type'] === 'object' && $schema['additionalProperties'] === false && $schema['required'] === ['kind'], 'closed schema');
verify($schema['properties']['kind']['enum'] === ['data','guide','clarify','unsupported'], 'intent kinds');
verify($schema['properties']['operation']['enum'] === ['children_presence','personnel_presence','children_lookup','personnel_lookup','medical_expiry','insurance_expiry','children_present_unique','personnel_present_unique'], 'eight operations, not count');
verify($schema['properties']['filters']['type'] === 'object' && $schema['properties']['filters']['additionalProperties'] === false && array_keys($schema['properties']['filters']['properties']) === ['name','from','to','sala'], 'closed filters');
verify($schema['properties']['view']['enum'] === ['present','roster'], 'views');
foreach (['http://evil/x', '../evil', '', str_repeat('a', 129)] as $model) fails(fn()=>new ConsultantOllama($model, 3, $fake), 'invalid model');
foreach ([0, 121] as $timeout) fails(fn()=>new ConsultantOllama('llama3', $timeout, $fake), 'invalid timeout');
fails(fn()=>$client->infer(''), 'empty prompt');
fails(fn()=>$client->infer(str_repeat('a', 16385)), 'oversized prompt');
foreach ([
 ['status'=>302,'body'=>'SECRET','error'=>''], ['status'=>500,'body'=>'SECRET','error'=>''],
 ['status'=>0,'body'=>'','error'=>'SECRET timeout'], ['status'=>200,'body'=>str_repeat('x',65537),'error'=>''],
 ['status'=>200,'body'=>'SECRET','error'=>''], ['status'=>200,'body'=>'{"response":"SECRET"}','error'=>''],
 ['status'=>200,'body'=>'{"response":"[]"}','error'=>''], ['status'=>200,'body'=>'{"response":42}','error'=>''],
 ['status'=>200,'body'=>'null','error'=>''], ['status'=>200,'body'=>'[]','error'=>''], ['status'=>200,'body'=>'42','error'=>''],
 ['status'=>200,'body'=>'{"response":"null"}','error'=>''], ['status'=>200,'body'=>'{"response":"42"}','error'=>''], ['status'=>200,'body'=>'{"response":"{"}','error'=>''],
] as $response) { $c = new ConsultantOllama('llama3', 3, fn(array $request): array => $response); fails(fn()=>$c->infer('x'), 'invalid response'); }
echo "consultant-ollama: $n checks OK\n";
