# MIDI Analysis Web App — Microservices Summary and Build Walkthrough

## 1. Project summary

This project is a small web application for uploading a MIDI file, analyzing its note distribution, and presenting a human-readable tonality result page.

The application was built around:

- CodeIgniter 4 as the web framework
- Python as the analysis engine
- PostgreSQL as the persistence layer
- a simple file-upload and result-render workflow

The end result is a page that lets a user:

1. upload a MIDI file,
2. trigger analysis,
3. receive a readable result view showing:
   - format
   - dominant key
   - enharmonic options
   - pitch histogram
   - tonality summary such as:
     "Tonality: A minor (confidence: 41.12%)"

## 2. Microservices-style decomposition

Although this is not a full distributed microservices system, the application's responsibilities can be organized into the following service-style components:

### 2.1 MIDI Ingest Service
Purpose:
- accept uploaded MIDI files
- validate that the file is present and valid
- store the temporary file in the writable upload area
- hand the file off for analysis

Implementation role in this app:
- handled by the CodeIgniter controller responsible for the upload request
- the upload endpoint is wired through the Route and controller flow

### 2.2 MIDI Analysis Service
Purpose:
- inspect the MIDI file
- extract note information
- compute pitch histogram
- infer the dominant key and basic tonal tendency

Implementation role in this app:
- implemented using Python with `mido`
- run as a separate command from the web app via `exec()`
- returns structured JSON payload to the controller

### 2.3 Result Persistence Service
Purpose:
- store analysis history, file metadata, and analysis output

Implementation role in this app:
- handled by the `MidiLogModel` and PostgreSQL table
- saves filename, dominant key, format type, and raw JSON output

### 2.4 Queue / Worker Service
Purpose:
- decouple large or slow-running work from the immediate request thread

Implementation role in this app:
- currently lightweight and synchronous
- the analysis is invoked immediately from the controller, but this is the right place to move to a worker queue later if the analysis becomes heavier or more frequent

### 2.5 Visualization Service
Purpose:
- convert analysis data into UI-friendly result charts and summary text

Implementation role in this app:
- the result view renders a histogram and a tonality summary
- the view translates the JSON payload into clean HTML for the browser

## 3. What the final webpage does

The final user-facing page displays:

- a high-level tonality statement in a readable sentence
- a dominant key and enharmonic options
- a pitch-class histogram showing distribution across A, A#, B, C, C#, D, D#, E, F, F#, G, G#
- a collapsible raw analysis payload for debug and inspection

This was done to make the result understandable to a non-expert viewer instead of forcing them to read raw JSON.

## 4. Step-by-step build process

### Step 1: restore the CodeIgniter framework bootstrap

The app initially failed to boot properly because the framework expected standard CodeIgniter application config files and path definitions.

What was repaired:
- `app/Config/Paths.php`
- standard config under `app/Config`
- writable runtime folder structure
- environment bootstrap path setup

This restored the ability to run:

```bash
php spark serve
```

### Step 2: fix the environment / server startup issue

The app needed a working `.env` configuration and correct app path resolution.

Important fixes:
- set the app environment to development
- ensure the system directory pointed to the vendor framework path
- ensure the default app path values were valid

Once this was fixed, the site served successfully on:

- `http://localhost:8080`

### Step 3: restore normal page rendering

A missing or broken controller/view scaffold caused the app to show framework error-rendering behavior instead of the custom page.

Files restored or corrected:
- `app/Controllers/Home.php`
- `app/Controllers/BaseController.php`
- `app/Views/welcome_message.php`
- related error views

This restored the app's ability to render normal HTML pages instead of throwing a generic error view error.

### Step 4: add the upload route and controller action

The upload flow needed a submit endpoint that the form could post to.

The route added was effectively:

- `POST midi/process`

This route was connected to the `MidiController::process()` method.

### Step 5: handle file upload safely

The controller now:

- reads the uploaded file from the request
- validates it before using it
- saves it into the writable uploads folder
- invokes the Python analysis script
- captures the script output
- decodes the JSON from the script

### Step 6: build the Python MIDI analyzer

The Python script in `scripts/analyze_midi.py` performs the real analysis.

It:

1. opens the uploaded MIDI file using `mido`
2. parses note-on and note-off events
3. converts note numbers into pitch classes (0-11)
4. builds a histogram of the note distribution
5. selects the most common pitch class as the dominant key indicator
6. computes enharmonic alternatives
7. infers a simple tonality hint based on the histogram
8. outputs JSON with fields such as:
   - `status`
   - `format`
   - `dominant_key`
   - `enharmonic_options`
   - `pitch_histogram`
   - `total_notes`
   - `top_pitch_classes`
   - `tonality_hint`
   - `tonality`
   - `confidence`
   - `triad_summary`

### Step 7: connect the controller to the result page

Once the Python JSON was produced, the controller:

- passed the decoded analysis payload into the view
- saved a log record into the database
- removed the temporary upload file
- returned the result page for the browser

### Step 8: replace the empty result view with a readable HTML page

The original result page was empty or too raw. It was replaced with a real visual page in:

- `app/Views/midi_result_view.php`

This page shows:
- the summary sentence
- the histogram bar layout
- the main fields in a human-friendly way
- the raw JSON in a collapsible block

### Step 9: fix database compatibility and persistence

The upload flow also surfaced a PostgreSQL schema mismatch.

A `MidiLogModel` expected timestamp columns such as `updated_at`, but the database table did not yet contain them.

A migration was added:

- `app/Database/Migrations/20260803000000_AddUpdatedAtToMidiAnalysisLogs.php`

This aligned the model with the database schema and let the log-save step complete cleanly.

## 5. How CodeIgniter worked in this project

CodeIgniter 4 is a PHP MVC web framework.

In this app, the runtime flow looked like this:

### Request path

1. The browser visits the upload page or submits the form.
2. CodeIgniter receives the request through the framework bootstrap.
3. The app route identifies which controller method should handle the request.

### Route handling

The route config in `app/Config/Routes.php` maps the incoming URL to the controller action.

For the upload and analysis workflow, the important route is the POST endpoint that points at `MidiController::process()`.

### Controller handling

`app/Controllers/MidiController.php` contains the main request handler.

It is responsible for:
- retrieving the uploaded file
- validating the file
- moving it into the writable uploads directory
- invoking the Python script
- decoding and forwarding the output to the view

### Model layer

The model layer is used to save analysis results into PostgreSQL.

The `MidiLogModel` handles:
- row insertion
- timestamp behavior
- interaction with the database configuration

### View layer

The final HTML is rendered from `app/Views/midi_result_view.php`.

This is where the readable result page is assembled:
- static HTML structure
- CSS for layout and histogram bars
- PHP output from the controller payload

### Configuration

The app depends heavily on CodeIgniter configuration files in `app/Config`.

These files control:
- path resolution
- routes
- environment behavior
- database settings
- app boot behavior

In this project, many of these files had to be restored so the framework could boot correctly.

## 6. What the analysis logic actually inferred

The Python analyzer is intentionally heuristic rather than a full professional music-theory engine.

It computes:
- note histogram across pitch classes
- dominant pitch class
- enharmonic options
- top 3 pitch classes
- a simple tonal guess such as major or minor
- a confidence score based on how strongly the triad-like pitch classes match major/minor structure

This means the system is useful for readable tonality summary, but it is not a full harmonic analysis engine yet.

## 7. Result of the work

The app now:

- boots and serves locally through `php spark serve`
- allows MIDI upload
- analyzes the uploaded file using Python
- persists the result in PostgreSQL
- renders a much more readable result page for end users

## 8. Notes for future improvement

The current design is a strong foundation for future growth.

Possible next evolution:

1. move the Python analysis into a dedicated worker service
2. add a queue such as Redis / job queue / background worker
3. split responsibilities into independent services:
   - ingest
   - analysis
   - persistence
   - visualization
4. upgrade the tonality engine to use stronger music-theory rules and weighted note duration analysis

## 9. Short architectural interpretation

If we describe the app in microservice terms, the architecture is:

- Web frontend: CodeIgniter pages and result display
- Processing worker: Python MIDI analysis script
- Data store: PostgreSQL analysis log table
- Presentation layer: HTML view with histogram visualization

The current implementation is a “service-oriented” architecture in spirit, but still runs as one local application process rather than as fully isolated networked microservices.
