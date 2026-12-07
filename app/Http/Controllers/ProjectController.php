<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateProjectJob;
use App\Jobs\RenderProjectJob;
use App\Models\Project;
use App\Services\ProjectFactory;
use App\Services\SystemCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    public function __construct(
        private ProjectFactory $factory,
        private SystemCheck $check,
    ) {}

    public function index(): Response
    {
        $projects = Project::query()->latest()->get(['id', 'title', 'status', 'timing_mode', 'created_at']);

        return Inertia::render('Projects/Index', [
            'projects' => $projects,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Projects/Create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'script' => ['required', 'string', 'max:200000'],
            'audio' => ['nullable', 'file', 'max:51200'],
        ]);

        $audioPath = null;
        $duration = null;
        if ($request->hasFile('audio')) {
            $audioPath = $this->factory->storeAudio($request->file('audio'));
            $duration = $this->factory->duration($this->factory->audioAbsolute($audioPath));
        }

        $project = $this->factory->create($data['title'], $data['script'], $audioPath, $duration);

        return redirect()->route('projects.show', $project);
    }

    public function show(Request $request, Project $project): Response
    {
        $latest = $project->latestVersion();
        $version = $latest;
        if ($request->filled('version')) {
            $version = $project->versions()->where('number', $request->integer('version'))->firstOrFail();
        }

        return Inertia::render('Projects/Show', [
            'project' => [
                'id' => $project->id,
                'title' => $project->title,
                'script' => $project->script,
                'status' => $project->status,
                'status_error' => $project->status_error,
                'timing_mode' => $project->timing_mode,
                'audio_duration_s' => $project->audio_duration_s,
                'style_preset' => $project->style_preset,
                'has_audio' => $project->audio_path !== null,
            ],
            'version' => $version ? [
                'id' => $version->id,
                'number' => $version->number,
                'approved' => $version->approved_at !== null,
                'note' => $version->note,
                'document' => $version->document,
                'story_state' => $version->story_state,
                'editable' => $latest && $version->id === $latest->id,
            ] : null,
            'versions' => $project->versions()->orderByDesc('number')->get(['id', 'number', 'note', 'approved_at', 'created_at']),
            'reports' => $project->reports()->latest()->limit(8)->get(['id', 'profile', 'status', 'created_at', 'error']),
            'cost' => $this->check->projectCost($project),
            'logs' => $project->logs()->latest()->limit(30)->get(['id', 'kind', 'model', 'chunk_index', 'scene_id', 'input_tokens', 'output_tokens', 'estimated_usd', 'created_at']),
        ]);
    }

    public function generate(Project $project)
    {
        $this->busy($project);
        $project->update(['status' => 'generating', 'status_error' => null]);
        GenerateProjectJob::dispatch($project->id);
        $this->drain();

        return redirect()->route('projects.show', $project);
    }

    public function approve(Project $project)
    {
        $version = $project->latestVersion();
        if (! $version) {
            return back()->with('error', 'There is no storyboard to approve.');
        }
        $version->forceFill(['approved_at' => now()])->save();

        return back()->with('status', 'Storyboard approved.');
    }

    public function render(Request $request, Project $project)
    {
        $profile = $request->validate(['profile' => ['required', 'in:draft,final']])['profile'];
        $this->busy($project);
        $project->update(['status' => 'rendering', 'status_error' => null]);
        RenderProjectJob::dispatch($project->id, $profile);
        $this->drain();

        return redirect()->route('projects.show', $project);
    }

    public function audio(Request $request, Project $project)
    {
        $request->validate(['audio' => ['required', 'file', 'max:51200']]);
        $path = $this->factory->storeAudio($request->file('audio'));
        $duration = $this->factory->duration($this->factory->audioAbsolute($path));
        $project->update([
            'audio_path' => $path,
            'audio_duration_s' => $duration,
            'timing_mode' => 'audio',
        ]);

        $version = $project->latestVersion();
        if ($version) {
            $phrases = array_map(fn ($scene) => $scene['narration'], $version->document['scenes']);
            $retimed = app(\App\Services\TimingService::class)->scenes($phrases, $duration, false);
            $document = $version->document;
            foreach ($document['scenes'] as $index => $scene) {
                $document['scenes'][$index]['start_s'] = $retimed[$index]['start_s'];
                $document['scenes'][$index]['duration_s'] = $retimed[$index]['duration_s'];
            }
            app(\App\Services\VersionStore::class)->fork($project, $document, $version->story_state, 'Retimed from audio');
        }

        return back()->with('status', 'Voiceover added and timings re-derived.');
    }

    public function video(Project $project, \App\Models\RenderReport $report)
    {
        if ($report->project_id !== $project->id || ! $report->output_path || ! is_file($report->output_path)) {
            abort(404);
        }

        return response()->file($report->output_path, ['Content-Type' => 'video/mp4']);
    }

    public function log(Project $project, \App\Models\GenerationLog $log)
    {
        if ($log->project_id !== $project->id) {
            abort(404);
        }

        return Inertia::render('Projects/Log', [
            'project' => ['id' => $project->id, 'title' => $project->title],
            'log' => $log,
        ]);
    }

    private function busy(Project $project): void
    {
        if (in_array($project->status, ['generating', 'rendering'], true)) {
            abort(409, 'This project is already working.');
        }
    }

    private function drain(): void
    {
        set_time_limit(0);
        Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--tries' => 1,
            '--timeout' => 3600,
        ]);
    }
}
