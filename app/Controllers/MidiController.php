<?php

namespace App\Controllers;

use App\Models\MidiLogModel;

class MidiController extends BaseController
{
    public function index()
    {
        return view('midi_upload_view');
    }

    public function process()
    {
        $file = $this->request->getFile('midi_file');

        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->back()->with('error', 'Upload failed.');
        }

        $newName = $file->getRandomName();
        $file->move(WRITEPATH . 'uploads', $newName);
        $filePath = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . $newName;

        $pythonCmd = 'python';
        $scriptPath = ROOTPATH . 'scripts' . DIRECTORY_SEPARATOR . 'analyze_midi.py';
        $command = escapeshellcmd($pythonCmd . ' ' . escapeshellarg($scriptPath) . ' ' . escapeshellarg($filePath) . ' 2>&1');

        $outputLines = [];
        $exitCode = 0;
        exec($command, $outputLines, $exitCode);
        $output = implode("\n", $outputLines);

        $data = json_decode($output, true);
        if (! is_array($data)) {
            @unlink($filePath);

            return view('midi_result_view', [
                'data' => [
                    'status' => 'error',
                    'message' => $output ?: 'Unable to analyze the uploaded MIDI file.',
                ],
                'raw_output' => $output,
            ]);
        }

        $model = new MidiLogModel();
        $model->save([
            'filename'      => $file->getClientName(),
            'format_type'   => $data['format'] ?? 0,
            'dominant_key'  => $data['dominant_key'] ?? 'N/A',
            'analysis_json' => $output,
        ]);

        @unlink($filePath);

        return view('midi_result_view', ['data' => $data, 'raw_output' => $output]);
    }
}