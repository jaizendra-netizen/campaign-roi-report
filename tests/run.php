<?php
declare(strict_types=1);
require __DIR__ . '/../src/CampaignRoi.php';
use OneGTMLab\CampaignRoi\CampaignRoi;

$fail = 0;
function check(string $name, bool $ok): void { global $fail; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; if (!$ok) { $fail++; } }
$csv = "campaign,spend,revenue\nA,100,400\nB,100,150\nB,100,50\nC,50,0\n";
$rows = CampaignRoi::fromCsv($csv, 3.0);
check('sorted by roas', array_column($rows, 'campaign') === ['A', 'B', 'C']);
check('merges duplicate campaigns', $rows[1]['spend'] === 200.0 && $rows[1]['revenue'] === 200.0);
check('roas and roi', abs($rows[0]['roas'] - 4.0) < 1e-9 && abs($rows[0]['roi'] - 3.0) < 1e-9);
check('verdicts', [$rows[0]['verdict'], $rows[1]['verdict'], $rows[2]['verdict']] === ['on target', 'below target', 'losing money']);
check('zero spend', CampaignRoi::line('Z', 0.0, 10.0, 3.0)['verdict'] === 'no spend');
try { CampaignRoi::fromCsv("campaign,spend\nA,1\n"); check('missing column', false); } catch (\InvalidArgumentException $e) { check('missing column', true); }
exit($fail ? 1 : 0);
