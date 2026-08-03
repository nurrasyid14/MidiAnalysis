import sys
import json
from collections import Counter
import mido

NOTE_NAMES = ["A", "A#", "B", "C", "C#", "D", "D#", "E", "F", "F#", "G", "G#"]

ENHARMONIC_TRIOS = {
    0: ("A", "G𝄪", "B𝄫"), 1: ("A#", "B♭", "C𝄫"), 2: ("B", "C♭", "A𝄪"),
    3: ("C", "B#", "D𝄫"), 4: ("C#", "D♭", "B𝄛"), 5: ("D", "C𝄪", "E𝄫"),
    6: ("D#", "E♭", "F𝄫"), 7: ("E", "F♭", "D𝄛"), 8: ("F", "E#", "G𝄫"),
    9: ("F#", "G♭", "E𝄛"), 10: ("G", "F𝄪", "A𝄫"), 11: ("G#", "A♭", "F𝄛")
}

def infer_tonality(counts, total_notes):
    if total_notes == 0:
        return {
            "root": "Unknown",
            "quality": "major",
            "confidence": 0.0,
            "summary": "Tonality: Unknown major/minor (confidence: 0.00%)",
        }

    root_candidates = [idx for idx, _ in counts.most_common(6)]
    best_score = -1
    best_candidate = {
        "root": "Unknown",
        "quality": "major",
        "confidence": 0.0,
        "summary": "Tonality: Unknown major/minor (confidence: 0.00%)",
    }

    for root in root_candidates:
        major_root = counts[root]
        major_third = counts[(root + 4) % 12]
        major_fifth = counts[(root + 7) % 12]
        major_score = major_root + major_third + major_fifth

        minor_root = counts[root]
        minor_third = counts[(root + 3) % 12]
        minor_fifth = counts[(root + 7) % 12]
        minor_score = minor_root + minor_third + minor_fifth

        if major_score >= minor_score:
            quality = "major"
            score = major_score
        else:
            quality = "minor"
            score = minor_score

        confidence = (score / total_notes) * 100
        if score > best_score:
            best_score = score
            best_candidate = {
                "root": NOTE_NAMES[root],
                "quality": quality,
                "confidence": round(confidence, 2),
                "summary": f"Tonality: {NOTE_NAMES[root]} {quality} (confidence: {confidence:.2f}%)",
            }

    return best_candidate


def analyze_midi(midi_path):
    try:
        midi = mido.MidiFile(midi_path)
        pitch_classes = []
        
        for track in midi.tracks:
            absolute_tick = 0
            active_notes = {}
            for msg in track:
                absolute_tick += msg.time
                if not msg.is_meta:
                    if msg.type == 'note_on' and msg.velocity > 0:
                        active_notes[(msg.channel, msg.note)] = True
                    elif msg.type == 'note_off' or (msg.type == 'note_on' and msg.velocity == 0):
                        key = (msg.channel, msg.note)
                        if key in active_notes:
                            active_notes.pop(key)
                            shifted = msg.note - 21  # A0 = 0 anchor
                            if 0 <= shifted <= 87:
                                pitch_classes.append(shifted % 12)

        counts = Counter(pitch_classes)
        total_notes = len(pitch_classes)
        dominant_idx = counts.most_common(1)[0][0] if counts else None
        dominant = NOTE_NAMES[dominant_idx] if dominant_idx is not None else "Unknown"
        enharmonics = ENHARMONIC_TRIOS.get(dominant_idx, ()) if dominant_idx is not None else ()
        top_pitch_classes = [NOTE_NAMES[idx] for idx, _ in counts.most_common(3)]
        tonality_hint = ", ".join(top_pitch_classes) if top_pitch_classes else "Unknown"
        tonality = infer_tonality(counts, total_notes)
        
        output = {
            "status": "success",
            "format": midi.type,
            "dominant_key": dominant,
            "enharmonic_options": list(enharmonics),
            "pitch_histogram": {NOTE_NAMES[i]: counts.get(i, 0) for i in range(12)},
            "unique_chromas": sorted(list(set(pitch_classes))),
            "total_notes": total_notes,
            "top_pitch_classes": top_pitch_classes,
            "tonality_hint": tonality_hint,
            "tonality": tonality['quality'],
            "confidence": tonality['confidence'],
            "triad_summary": tonality['summary'],
        }
        print(json.dumps(output))

    except Exception as e:
        error_result = {
            "status": "error",
            "message": str(e)
        }
        print(json.dumps(error_result))
        sys.exit(1)

if __name__ == "__main__":
    if len(sys.argv) > 1:
        analyze_midi(sys.argv[1])
    else:
        print(json.dumps({"status": "error", "message": "No MIDI file path provided."}))
        sys.exit(1)