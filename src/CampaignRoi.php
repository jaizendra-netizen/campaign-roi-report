<?php
declare(strict_types=1);

namespace OneGTMLab\CampaignRoi;

/** Spend against revenue per campaign: ROI, ROAS and the verdict against your own ROAS target. */
final class CampaignRoi
{
    /** @return list<array{campaign:string,spend:float,revenue:float,roi:float,roas:float,verdict:string}> */
    public static function fromCsv(string $csv, float $targetRoas = 3.0): array
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv));
        $head = array_map('trim', str_getcsv((string) array_shift($lines), ',', '"', ''));
        foreach (['campaign', 'spend', 'revenue'] as $need) {
            if (!in_array($need, $head, true)) {
                throw new \InvalidArgumentException("missing column: $need");
            }
        }
        $byName = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $row = array_combine($head, array_map('trim', str_getcsv($line, ',', '"', '')));
            if (!is_numeric($row['spend']) || !is_numeric($row['revenue'])) {
                throw new \InvalidArgumentException("non-numeric spend or revenue for {$row['campaign']}");
            }
            $c = $row['campaign'];
            $byName[$c] ??= ['spend' => 0.0, 'revenue' => 0.0];
            $byName[$c]['spend'] += (float) $row['spend'];
            $byName[$c]['revenue'] += (float) $row['revenue'];
        }
        $out = [];
        foreach ($byName as $name => $v) {
            $out[] = self::line($name, $v['spend'], $v['revenue'], $targetRoas);
        }
        usort($out, fn ($a, $b) => $b['roas'] <=> $a['roas']);
        return $out;
    }

    /** @return array{campaign:string,spend:float,revenue:float,roi:float,roas:float,verdict:string} */
    public static function line(string $name, float $spend, float $revenue, float $target): array
    {
        $roas = $spend > 0 ? $revenue / $spend : 0.0;
        $roi = $spend > 0 ? ($revenue - $spend) / $spend : 0.0;
        $verdict = $spend <= 0 ? 'no spend' : ($roas >= $target ? 'on target' : ($roas >= 1.0 ? 'below target' : 'losing money'));
        return ['campaign' => $name, 'spend' => $spend, 'revenue' => $revenue, 'roi' => $roi, 'roas' => $roas, 'verdict' => $verdict];
    }

    /** @param list<array{campaign:string,spend:float,revenue:float,roi:float,roas:float,verdict:string}> $rows */
    public static function render(array $rows, float $target): string
    {
        $o = sprintf("%-22s %9s %9s %7s %6s  %s\n", 'campaign', 'spend', 'revenue', 'ROI', 'ROAS', 'verdict');
        $s = 0.0;
        $r = 0.0;
        foreach ($rows as $x) {
            $o .= sprintf("%-22s %9.0f %9.0f %6.0f%% %5.2fx  %s\n", $x['campaign'], $x['spend'], $x['revenue'], $x['roi'] * 100, $x['roas'], $x['verdict']);
            $s += $x['spend'];
            $r += $x['revenue'];
        }
        $t = self::line('ALL', $s, $r, $target);
        return $o . sprintf("%-22s %9.0f %9.0f %6.0f%% %5.2fx  target ROAS %.1fx\n", 'ALL', $s, $r, $t['roi'] * 100, $t['roas'], $target);
    }
}
