<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Support\DeploymentMode;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

class ResourceController extends Controller
{
    public function dashboard(Request $request, DeploymentMode $deployment)
    {
        $portfolio = $this->portfolio($request);

        $resources = collect(config('admin.resources'))
            ->map(fn ($definition, $resource) => $definition + [
                'count' => $portfolio->$resource()->count(),
            ]);

        return view('admin.dashboard', [
            'resources' => $resources,
            'portfolio' => $portfolio,
            'publicUrl' => $deployment->publicUrl($portfolio),
        ]);
    }

    public function index(Request $request, string $res)
    {
        $d = $this->def($res);
        $query = $this->ownedResource($request, $res);

        [$col, $dir] = array_pad(
            explode(':', $d['order']),
            2,
            'asc'
        );

        $rows = $query->orderBy($col, $dir)->get();

        return view('admin.index', compact('res', 'd', 'rows'));
    }

    public function create(Request $request, string $res)
    {
        $d = $this->def($res);
        $item = $this->ownedResource($request, $res)->make();

        foreach ($d['fields'] as $name => $f) {
            if (array_key_exists('default', $f)) {
                $item->{$name} = $f['default'];
            }
        }

        return view('admin.form', compact('res', 'd', 'item'));
    }

    public function store(Request $request, string $res)
    {
        $d = $this->def($res);

        $this->ownedResource($request, $res)
            ->create($this->validated($request, $d));

        return redirect()
            ->route('admin.index', $res)
            ->with('ok', 'Saved.');
    }

    public function edit(Request $request, string $res, int $id)
    {
        $d = $this->def($res);

        $item = $this->ownedResource($request, $res)
            ->findOrFail($id);

        return view('admin.form', compact('res', 'd', 'item'));
    }

    public function update(Request $request, string $res, int $id)
    {
        $d = $this->def($res);

        $item = $this->ownedResource($request, $res)
            ->findOrFail($id);

        $item->update($this->validated($request, $d, $id));

        return redirect()
            ->route('admin.index', $res)
            ->with('ok', 'Saved.');
    }

    public function destroy(Request $request, string $res, int $id)
    {
        $this->ownedResource($request, $res)
            ->findOrFail($id)
            ->delete();

        return redirect()
            ->route('admin.index', $res)
            ->with('ok', 'Deleted.');
    }

    protected function portfolio(Request $request): Portfolio
    {
        $portfolio = $request->attributes->get('portfolio');

        abort_unless($portfolio instanceof Portfolio, 403);

        return $portfolio;
    }

    protected function ownedResource(
        Request $request,
        string $res
    ): HasMany {
        $this->def($res);

        return $this->portfolio($request)->$res();
    }

    protected function def(string $res): array
    {
        $d = config("admin.resources.$res");

        abort_unless($d, 404);

        return $d;
    }

    protected function validated(
        Request $request,
        array $d,
        ?int $id = null
    ): array {
        $rules = [];

        foreach ($d['fields'] as $name => $f) {
            $rules[$name] = str_replace(
                '{id}',
                $id === null ? 'NULL' : (string) $id,
                $f['rules'] ?? 'nullable'
            );
        }

        $data = $request->validate($rules);

        foreach ($d['fields'] as $name => $f) {
            $type = $f['type'] ?? 'text';

            if ($type === 'checkbox') {
                $data[$name] = $request->boolean($name);
            } elseif ($type === 'number') {
                $data[$name] = (int) ($data[$name] ?? 0);
            } elseif (! array_key_exists($name, $data)) {
                $data[$name] = null;
            }
        }

        return $data;
    }
}
