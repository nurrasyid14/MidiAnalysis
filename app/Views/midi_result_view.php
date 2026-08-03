<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MIDI Analyzer - Results</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f7f6;
            margin: 0;
            padding: 40px;
            display: flex;
            justify-content: center;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            width: min(760px, 100%);
        }
        h2 { color: #333; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        .result-item { margin: 15px 0; font-size: 16px; }
        .label { font-weight: bold; color: #555; }
        .summary {
            font-size: 22px;
            font-weight: bold;
            color: #14532d;
            margin: 20px 0;
        }
        .subtle { color: #666; font-size: 14px; }
        .histogram {
            margin: 20px 0;
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 8px;
            align-items: end;
        }
        .bar-wrap {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .bar {
            width: 100%;
            min-height: 6px;
            border-radius: 4px 4px 0 0;
            background: linear-gradient(180deg, #60a5fa, #2563eb);
        }
        .bar-label {
            font-size: 12px;
            color: #444;
        }
        .bar-value {
            font-size: 11px;
            color: #666;
        }
        pre {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border: 1px solid #ddd;
            overflow-x: auto;
            font-size: 13px;
            margin-top: 10px;
        }
        details {
            margin-top: 20px;
        }
        details summary {
            cursor: pointer;
            font-weight: bold;
            color: #0f172a;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            text-decoration: none;
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 4px;
        }
        a:hover { background: #5a6268; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Analysis Results</h2>

        <div class="summary">
            <?= esc($data['triad_summary'] ?? sprintf('Tonality: %s %s (confidence: %.2f%%)', $data['dominant_key'] ?? 'Unknown', $data['tonality'] ?? 'major', $data['confidence'] ?? 0)) ?>
        </div>

        <div class="result-item"><span class="label">MIDI Format:</span> Type <?= esc($data['format'] ?? 'Unknown') ?></div>
        <div class="result-item"><span class="label">Dominant Key:</span> <?= esc($data['dominant_key'] ?? 'N/A') ?></div>
        <div class="result-item"><span class="label">Enharmonic Options:</span> <?= esc(implode(', ', $data['enharmonic_options'] ?? [])) ?></div>
        <div class="result-item"><span class="label">Tonality Hint:</span> <?= esc($data['tonality_hint'] ?? 'N/A') ?></div>
        <div class="result-item"><span class="label">Top Pitch Classes:</span> <?= esc(implode(', ', $data['top_pitch_classes'] ?? [])) ?></div>
        <div class="result-item"><span class="label">Total Notes Analyzed:</span> <?= esc($data['total_notes'] ?? 0) ?></div>

        <?php
            $histogram = $data['pitch_histogram'] ?? [];
            $maxHistogram = 0;
            foreach ($histogram as $value) {
                $maxHistogram = max($maxHistogram, (int) $value);
            }
        ?>

        <div class="result-item">
            <div class="label">Pitch-Class Histogram</div>
            <div class="histogram">
                <?php foreach ($histogram as $note => $count): ?>
                    <div class="bar-wrap">
                        <div class="bar-value"><?= esc($count) ?></div>
                        <div class="bar" style="height: <?= $maxHistogram > 0 ? max(6, round(($count / $maxHistogram) * 160)) : 6 ?>px;"></div>
                        <div class="bar-label"><?= esc($note) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <details>
            <summary>Show raw analysis payload</summary>
            <pre><?= esc(json_encode($data, JSON_PRETTY_PRINT)) ?></pre>
        </details>

        <a href="<?= base_url('/') ?>">Upload Another MIDI</a>
    </div>
</body>
</html>