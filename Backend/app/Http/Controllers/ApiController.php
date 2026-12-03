<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\CartItem;
use App\Models\Destination;
use App\Models\MarketplaceItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ApiController extends Controller
{
    private function tokenFor(User $user): string
    {
        $plainToken = Str::random(64);
        $user->api_token = hash('sha256', $plainToken);
        $user->save();
        return $plainToken;
    }

    private function userPayload(User $user, ?string $token = null): array
    {
        $payload = $user->only(['id', 'name', 'email', 'phone', 'address', 'account_type', 'avatar', 'created_at']);
        if ($token) $payload['token'] = $token;
        return $payload;
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'accountType' => ['nullable', 'string', 'max:50'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => Hash::make($data['password']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'account_type' => $data['accountType'] ?? 'Personal',
        ]);

        $token = $this->tokenFor($user);
        return response()->json(['user' => $this->userPayload($user, $token)], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', Str::lower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'The email or password is incorrect.'], 422);
        }

        $token = $this->tokenFor($user);
        return response()->json(['user' => $this->userPayload($user, $token)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->userPayload($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$request->user()->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:2000'],
            'accountType' => ['nullable', 'string', 'max:50'],
            'avatar' => ['nullable', 'string'],
        ]);

        $user = $request->user();
        $user->update([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'account_type' => $data['accountType'] ?? $user->account_type,
            'avatar' => $data['avatar'] ?? $user->avatar,
        ]);

        return response()->json(['user' => $this->userPayload($user)]);
    }

    public function deleteAccount(Request $request): JsonResponse
    {
        $request->user()->delete();
        return response()->json(['message' => 'Account deleted.']);
    }

    public function destinations(): JsonResponse
    {
        $destinations = Destination::with('owner')->latest()->get()->map(function ($destination) {
            $data = [
                'id' => $destination->id,
                'owner_id' => $destination->owner_id,
                'name' => $destination->name,
                'category' => $destination->category,
                'location' => $destination->location,
                'image_url' => $destination->image_url,
                'overview' => $destination->overview,
                'activities' => $destination->activities,
                'includes' => $destination->includes,
                'host' => $destination->host,
                'price' => $destination->price,
                'created_at' => $destination->created_at,
                'updated_at' => $destination->updated_at,
            ];
            $data['img'] = $destination->image_url;
            $data['owner'] = $destination->owner ? [
                'name' => $destination->owner->name,
                'accountType' => $destination->owner->account_type,
                'email' => $destination->owner->email,
                'phone' => $destination->owner->phone,
                'address' => $destination->owner->address,
                'avatar' => $destination->owner->avatar,
            ] : null;
            $data['price'] = 'from ₱'.number_format((float) $destination->price, 0).' / guest';
            return $data;
        });
        return response()->json(['destinations' => $destinations]);
    }

    public function storeDestination(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'location' => ['nullable', 'string', 'max:255'],
            'img' => ['nullable', 'string'],
            'description' => ['required', 'string'],
            'activities' => ['nullable', 'string'],
            'includes' => ['nullable', 'string'],
            'host' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:1'],
        ]);

        $destination = Destination::create([
            'owner_id' => $request->user()->id,
            'name' => $data['name'],
            'category' => $data['category'],
            'location' => $data['location'] ?? null,
            'image_url' => $data['img'] ?? null,
            'overview' => $data['description'],
            'activities' => $data['activities'] ?? null,
            'includes' => $data['includes'] ?? null,
            'host' => $data['host'] ?? null,
            'price' => $data['price'],
        ]);

        return response()->json(['destination' => $destination], 201);
    }

    public function marketplace(): JsonResponse
    {
        $items = MarketplaceItem::with('seller')->latest()->get()->map(fn ($item) => [
            'id' => 'm'.$item->id,
            'name' => $item->name,
            'category' => $item->category,
            'price' => (float) $item->price,
            'img' => $item->image_url,
            'description' => $item->description,
            'stock' => $item->stock,
            'seller' => $item->seller ? [
                'name' => $item->seller->name,
                'accountType' => $item->seller->account_type,
                'email' => $item->seller->email,
                'phone' => $item->seller->phone,
                'address' => $item->seller->address,
                'avatar' => $item->seller->avatar,
            ] : null,
        ]);
        return response()->json(['items' => $items]);
    }

    public function storeMarketplaceItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:1'],
            'stock' => ['required', 'integer', 'min:1'],
            'description' => ['required', 'string'],
            'img' => ['nullable', 'string'],
        ]);

        $item = MarketplaceItem::create([
            'seller_id' => $request->user()->id,
            'name' => $data['name'],
            'category' => $data['category'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'description' => $data['description'],
            'image_url' => $data['img'] ?? null,
        ]);

        return response()->json(['item' => $item], 201);
    }

    public function cart(Request $request): JsonResponse
    {
        $cart = CartItem::with('item.seller')->where('user_id', $request->user()->id)->get()->map(fn ($line) => [
            'itemId' => 'm'.$line->marketplace_item_id,
            'name' => $line->item->name,
            'price' => (float) $line->item->price,
            'img' => $line->item->image_url,
            'quantity' => $line->quantity,
            'seller' => $line->item->seller ? ['name' => $line->item->seller->name] : null,
        ]);
        return response()->json(['cart' => $cart]);
    }

    public function updateCart(Request $request): JsonResponse
    {
        $data = $request->validate([
            'itemId' => ['required', 'string'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);
        $itemId = (int) preg_replace('/\D/', '', $data['itemId']);
        abort_if($itemId < 1, 422, 'Invalid marketplace item.');

        $item = MarketplaceItem::lockForUpdate()->findOrFail($itemId);
        abort_if($item->stock < 1, 422, 'This item is out of stock.');

        $quantity = min($data['quantity'], $item->stock);

        CartItem::updateOrCreate(
            ['user_id' => $request->user()->id, 'marketplace_item_id' => $item->id],
            ['quantity' => $quantity]
        );

        return $this->cart($request);
    }

    public function removeCart(Request $request, int $itemId): JsonResponse
    {
        CartItem::where('user_id', $request->user()->id)->where('marketplace_item_id', $itemId)->delete();
        return $this->cart($request);
    }

    public function checkout(Request $request): JsonResponse
    {
        $data = $request->validate([
            'receiver.name' => ['required', 'string', 'max:255'],
            'receiver.phone' => ['required', 'string', 'max:30'],
            'receiver.address' => ['required', 'string', 'max:2000'],
        ]);

        $result = DB::transaction(function () use ($request, $data) {
            $lines = CartItem::where('user_id', $request->user()->id)->lockForUpdate()->get();
            abort_if($lines->isEmpty(), 422, 'Cart is empty.');

            $items = MarketplaceItem::whereIn('id', $lines->pluck('marketplace_item_id')->filter()->unique())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            foreach ($lines as $line) {
                $item = $items->get($line->marketplace_item_id);
                abort_if(! $item, 422, 'One or more items are no longer available.');
                abort_if($line->quantity > $item->stock, 422, 'One or more items are out of stock.');
                $total += (float) $item->price * $line->quantity;
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'receiver_name' => $data['receiver']['name'],
                'receiver_phone' => $data['receiver']['phone'],
                'receiver_address' => $data['receiver']['address'],
                'payment_method' => 'Cash on Delivery (COD)',
                'total' => $total,
                'status' => 'confirmed',
            ]);

            foreach ($lines as $line) {
                $item = $items->get($line->marketplace_item_id);
                OrderItem::create([
                    'order_id' => $order->id,
                    'marketplace_item_id' => $line->marketplace_item_id,
                    'name' => $item->name,
                    'price' => $item->price,
                    'quantity' => $line->quantity,
                ]);
                $item->decrement('stock', $line->quantity);
            }

            CartItem::where('user_id', $request->user()->id)->delete();
            return $order->load('items');
        });

        return response()->json(['order' => $result], 201);
    }

    public function saved(Request $request): JsonResponse
    {
        $destinations = $request->user()->belongsToMany(Destination::class, 'saved_destinations')->latest('saved_destinations.created_at')->get();
        return response()->json(['destinations' => $destinations]);
    }

    public function toggleSaved(Request $request, int $destinationId): JsonResponse
    {
        $destination = Destination::findOrFail($destinationId);
        $user = $request->user();
        $exists = $user->belongsToMany(Destination::class, 'saved_destinations')->where('destinations.id', $destination->id)->exists();
        if ($exists) $user->belongsToMany(Destination::class, 'saved_destinations')->detach($destination->id);
        else $user->belongsToMany(Destination::class, 'saved_destinations')->attach($destination->id);
        return $this->saved($request);
    }

    public function bookings(Request $request): JsonResponse
    {
        $bookings = Booking::with('destination')->where('user_id', $request->user()->id)->latest()->get();
        return response()->json(['bookings' => $bookings]);
    }

    public function storeBooking(Request $request): JsonResponse
    {
        $data = $request->validate([
            'destinationId' => ['required', 'integer', 'exists:destinations,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'guests' => ['required', 'string', 'max:30'],
            'activity' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
        ]);

        $booking = Booking::create([
            'user_id' => $request->user()->id,
            'destination_id' => $data['destinationId'],
            'date' => $data['date'],
            'guests' => $data['guests'],
            'activity' => $data['activity'],
            'guest_name' => $data['name'],
            'guest_email' => $data['email'],
            'status' => 'requested',
        ]);

        return response()->json(['booking' => $booking->load('destination')], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->update(['api_token' => null]);
        return response()->json(['message' => 'Logged out.']);
    }

    public function myMarketplaceItems(Request $request): JsonResponse
    {
        $items = MarketplaceItem::where('seller_id', $request->user()->id)->latest()->get()->map(fn ($item) => [
            'id' => 'm'.$item->id,
            'name' => $item->name,
            'category' => $item->category,
            'price' => (float) $item->price,
            'img' => $item->image_url,
            'description' => $item->description,
            'stock' => $item->stock,
        ]);
        return response()->json(['items' => $items]);
    }

    public function unlistMarketplaceItem(Request $request, int $itemId): JsonResponse
    {
        MarketplaceItem::where('id', $itemId)->where('seller_id', $request->user()->id)->delete();
        return $this->myMarketplaceItems($request);
    }

    public function orders(Request $request): JsonResponse
    {
        $orders = Order::with('items')->where('user_id', $request->user()->id)->latest()->get();
        return response()->json(['orders' => $orders]);
    }
}
