<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $sellerWasMissing = ! User::where('email', 'agrisuroy@gmail.com')->exists();

        $seller = User::updateOrCreate(
            ['email' => 'agrisuroy@gmail.com'],
            [
                'name' => 'AgriSuroy Co-op',
                'phone' => '+63 917 000 1001',
                'address' => 'Butuan City, Agusan del Norte',
                'account_type' => 'Group / Organization',
                ...($sellerWasMissing ? ['password' => Hash::make('password')] : []),
            ]
        );

        $destinations = [
            ['Mount Mayapay', 'Adventure', 'A 675-meter mountain east of Butuan City with wide views over the Agusan Valley.', 'Viewpoint hike · Sunrise trek', 'Local guide, welcome snack, shared stories', 'Hosted by local trek guides in Butuan City.', 450, 'https://images.pexels.com/photos/12029295/pexels-photo-12029295.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['Bood Promontory Eco Park', 'Nature', 'A historic wooded hill in Barangay Pinamanculan overlooking Butuan Bay and the Masao River.', 'Heritage walk · Tree park stroll', 'Local guide, park entry, welcome snack', 'Managed by the Butuan City local government.', 200, 'https://images.pexels.com/photos/27138224/pexels-photo-27138224.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['Balangay Shrine Museum', 'Culture', 'The graveyard of Balangay 1, a wooden plank boat dated to 320 AD, plus ancient balangay boats.', 'Museum tour · Archaeological site visit', 'Museum guide, entrance pass, local stories', 'National Museum of the Philippines — Butuan branch.', 50, 'https://commons.wikimedia.org/wiki/Special:FilePath/Golden_Tara_-_panoramio.jpg?width=800'],
            ['Agusan River Cruise', 'Nature', 'Cruise the Agusan River past the cable-stayed Macapagal Bridge and riverine communities.', 'River cruise · Bridge sighting · Birdwatching', 'River guide, safety gear, welcome snack', 'Hosted by community river guides in Butuan.', 600, 'https://commons.wikimedia.org/wiki/Special:FilePath/MacapagalBridge.jpg?width=800'],
            ['Lake Mainit Eco Escape', 'Nature', 'The Philippines fourth largest lake, shared by Agusan del Norte and Surigao del Norte.', 'Lakeside walk · Community visit', 'Local host, community tour, refreshments', 'Hosted by lakeside communities in Jabonga.', 500, 'https://images.pexels.com/photos/35669317/pexels-photo-35669317.jpeg?auto=compress&cs=tinysrgb&w=800'],
            ['Palagsing & Unaw Food Trail', 'Food', 'Taste palagsing and other unaw-based treats in old Banza, Butuan.', 'Food tasting · Market walk', 'Food guide, tasting portions, market stories', 'Hosted by Banza food makers in Butuan.', 350, 'https://images.pexels.com/photos/36499543/pexels-photo-36499543.jpeg?auto=compress&cs=tinysrgb&w=800'],
        ];

        foreach ($destinations as [$name, $category, $overview, $activities, $includes, $host, $price, $image]) {
            \App\Models\Destination::updateOrCreate(['owner_id' => $seller->id, 'name' => $name], ['category' => $category, 'image_url' => $image, 'overview' => $overview, 'activities' => $activities, 'includes' => $includes, 'host' => $host, 'price' => $price]);
        }

        $items = [
            ['Caraga Wild Honey', 'Produce', 320, 12, 'Raw forest honey from local beekeepers.', 'https://images.pexels.com/photos/1638280/pexels-photo-1638280.jpeg?auto=compress&cs=tinysrgb&w=600'],
            ['Heirloom Rice (5kg)', 'Produce', 450, 20, 'Aromatic local rice from Caraga paddies.', 'https://images.pexels.com/photos/4110256/pexels-photo-4110256.jpeg?auto=compress&cs=tinysrgb&w=600'],
            ['Robusta Coffee Beans (250g)', 'Food', 280, 15, 'Sun-dried beans from highland growers.', 'https://images.pexels.com/photos/894695/pexels-photo-894695.jpeg?auto=compress&cs=tinysrgb&w=600'],
            ['Handwoven Bamboo Basket', 'Crafts', 550, 6, 'Woven by local artisans.', 'https://images.pexels.com/photos/31047258/pexels-photo-31047258.jpeg?auto=compress&cs=tinysrgb&w=600'],
            ['Organic Seedling Kit', 'Plants', 190, 30, 'Start your own farm garden.', 'https://images.pexels.com/photos/1002703/pexels-photo-1002703.jpeg?auto=compress&cs=tinysrgb&w=600'],
            ['Caraga Spiced Vinegar', 'Food', 160, 25, 'Small-batch flavored vinegar.', 'https://images.pexels.com/photos/533360/pexels-photo-533360.jpeg?auto=compress&cs=tinysrgb&w=600'],
        ];

        foreach ($items as [$name, $category, $price, $stock, $description, $image]) {
            \App\Models\MarketplaceItem::updateOrCreate(['seller_id' => $seller->id, 'name' => $name], ['category' => $category, 'price' => $price, 'stock' => $stock, 'description' => $description, 'image_url' => $image]);
        }
    }
}
