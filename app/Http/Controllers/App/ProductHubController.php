<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductHubController extends Controller
{
    public function home(): RedirectResponse
    {
        $default = auth()->user()->default_product;

        if ($default && auth()->user()->canAccessProduct($default)) {
            return redirect()->route('app.products.open', $default);
        }

        return redirect()->route('app.products.index');
    }

    public function index(): View
    {
        $user = auth()->user();
        $products = collect(config('qcomos.product_modules'))
            ->filter(fn ($module, $product) => $user->canAccessProduct($product));

        return view('app.products.index', [
            'products' => $products,
            'defaultProduct' => $user->default_product,
        ]);
    }

    public function open(string $product): View|RedirectResponse
    {
        $module = config('qcomos.product_modules.'.$product);
        abort_unless($module, 404);
        abort_unless(auth()->user()->canAccessProduct($product), 403);

        if ($module['state'] === 'preview') {
            return view('app.products.preview', ['product' => $product, 'module' => $module]);
        }

        return match ($product) {
            'adpilot' => redirect()->route('app.dashboard'),
            'salespilot' => redirect()->route('app.sales.dashboard'),
            'reconpilot' => redirect()->route('app.reconciliation.settlements'),
            default => abort(404),
        };
    }

    public function setDefault(Request $request): RedirectResponse
    {
        $product = $request->input('product') ?: null;

        if ($product !== null && ! auth()->user()->canAccessProduct((string) $product)) {
            return back()->withErrors(['product' => 'That product is not included in your plan.']);
        }

        if ($product !== null && ! array_key_exists((string) $product, config('qcomos.product_modules'))) {
            abort(422);
        }
        if ($product !== null && config('qcomos.product_modules.'.$product.'.state') !== 'live') {
            return back()->withErrors(['product' => 'Only available products can be selected as your sign-in destination.']);
        }

        auth()->user()->forceFill(['default_product' => $product])->save();

        return back()->with('status', $product
            ? config('qcomos.product_modules.'.$product.'.name').' is now your default landing page.'
            : 'Your product overview will open when you sign in.');
    }
}
