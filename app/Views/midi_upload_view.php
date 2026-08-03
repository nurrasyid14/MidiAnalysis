<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MIDI Analyzer - Upload</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f7f6; margin: 0; padding: 50px; display: flex; justify-content: center; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 400px; text-align: center; }
        h2 { color: #333; }
        input[type="file"] { margin: 20px 0; width: 100%; }
        button { background: #007bff; color: white; border: none; padding: 10px 20px; border-radius: 4px; cursor: pointer; font-size: 16px; width: 100%; }
        button:hover { background: #0056b3; }
        .error { color: #d9534f; margin-top: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Upload MIDI File</h2>
        <?php if (session()->has('error')): ?>
            <div class="error"><?= session('error') ?></div>
        <?php endif; ?>
        <form action="<?= base_url('midi/process') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="file" name="midi_file" accept=".mid, .midi" required>
            <button type="submit">Analyze MIDI</button>
        </form>
    </div>
</body>
</html>