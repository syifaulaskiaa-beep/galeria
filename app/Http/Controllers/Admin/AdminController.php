<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Artwork;
use App\Models\AuditLog;
use App\Models\Bid;
use App\Models\Lot;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    public function dashboard()
    {
        $paid = Order::where('status', 'paid');

        return view('admin.dashboard', [
            'stats' => [
                'Karya menunggu kurasi' => Artwork::where('status', 'submitted')->count(),
                'Lot berlangsung' => Lot::where('status', 'open')->count(),
                'Total tawaran' => Bid::count(),
                'Pengguna' => User::count(),
            ],
            'revenue' => [
                'Harga palu terbayar' => (clone $paid)->sum('hammer_price'),
                'Bagian seniman' => (clone $paid)->sum('artist_share'),
                'Bagian galeri' => (clone $paid)->sum('gallery_share'),
                'Bagian platform' => (clone $paid)->sum('platform_share'),
            ],
            'live' => Lot::with('artwork')->where('status', 'open')->orderBy('closes_at')->limit(6)->get(),
            'logs' => AuditLog::with('user')->latest('id')->limit(8)->get(),
        ]);
    }

    public function users()
    {
        return view('admin.users', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);

        abort_if($user->id === auth()->id(), 422, 'Anda tidak dapat mengubah peran Anda sendiri.');

        $old = $user->role;
        $user->update(['role' => $data['role']]);
        AuditLog::record('user.role_changed', $user, ['from' => $old, 'to' => $data['role']]);

        return back()->with('status', "Peran {$user->name} diubah.");
    }

    public function audit()
    {
        return view('admin.audit', ['logs' => AuditLog::with('user')->latest('id')->paginate(30)]);
    }

    public function orders()
    {
        return view('admin.orders', ['orders' => Order::with('lot.artwork', 'buyer')->latest()->paginate(20)]);
    }
}
