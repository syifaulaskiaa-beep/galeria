<?php

namespace App\Http\Controllers\Artist;

use App\Http\Controllers\Controller;
use App\Models\Artwork;
use App\Models\AuditLog;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ArtworkController extends Controller
{
    public function index()
    {
        $artworks = auth()->user()->artworks()->with('lot')->latest()->get();

        return view('artist.index', ['artworks' => $artworks]);
    }

    public function create()
    {
        return view('artist.create', ['mediums' => config('galeria.mediums')]);
    }

    public function store(Request $request)
    {
        // Diagnosis unggahan: tampilkan sebab sebenarnya bila PHP gagal menerima file
        $foto = $request->file('image');
        if ($foto && ! $foto->isValid()) {
            $arti = [
                UPLOAD_ERR_INI_SIZE => 'ukuran melebihi upload_max_filesize di php.ini',
                UPLOAD_ERR_FORM_SIZE => 'ukuran melebihi batas formulir',
                UPLOAD_ERR_PARTIAL => 'file hanya terunggah sebagian',
                UPLOAD_ERR_NO_FILE => 'tidak ada file',
                UPLOAD_ERR_NO_TMP_DIR => 'folder sementara PHP tidak ditemukan (atur upload_tmp_dir di php.ini)',
                UPLOAD_ERR_CANT_WRITE => 'PHP tidak bisa menulis file ke disk',
                UPLOAD_ERR_EXTENSION => 'diblokir oleh ekstensi PHP',
            ][$foto->getError()] ?? 'tidak diketahui';

            return back()->withInput()->withErrors(['image' => 'Foto gagal diunggah: kode '.$foto->getError().', '.$arti.'.']);
        }

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'medium' => ['required', Rule::in(config('galeria.mediums'))],
            'year' => 'required|integer|min:1900|max:'.(date('Y') + 1),
            'dimensions' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:2000',
            'starting_price' => 'required|integer|min:100000',
            'reserve_price' => 'required|integer|gte:starting_price',
            'image' => 'required|image|max:4096',
        ], [
            'reserve_price.gte' => 'Harga cadangan tidak boleh lebih rendah dari harga awal.',
            'starting_price.min' => 'Harga awal minimal Rp 100.000. Tulis angka saja, tanpa titik.',
            'starting_price.integer' => 'Harga awal harus berupa angka saja, tanpa titik atau tulisan Rp.',
            'reserve_price.integer' => 'Harga cadangan harus berupa angka saja, tanpa titik atau tulisan Rp.',
            'image.required' => 'Foto karya wajib dipilih.',
            'image.uploaded' => 'Foto gagal diunggah. Kemungkinan ukurannya melebihi batas server. Coba foto yang lebih kecil (di bawah 2 MB).',
            'image.image' => 'File harus berupa gambar JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 4 MB.',
        ]);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('artworks', 'public');
        }
        unset($data['image']);

        $artwork = Artwork::create($data + [
            'artist_id' => auth()->id(),
            'palette' => random_int(1, 5),
            'status' => 'submitted',
        ]);

        AuditLog::record('artwork.submitted', $artwork);

        return redirect()->route('artist.artworks.index')->with('status', 'Karya diajukan dan menunggu kurasi.');
    }

    public function earnings()
    {
        $orders = Order::with('lot.artwork')
            ->whereHas('lot.artwork', fn ($q) => $q->where('artist_id', auth()->id()))
            ->latest()->get();

        return view('artist.earnings', ['orders' => $orders]);
    }
}