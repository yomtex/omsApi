<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\KycVerification;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductQna;
use App\Models\ProductReview;
use App\Models\Profile;
use App\Models\SellerPlan;
use App\Models\SellerReview;
use App\Models\SellerVerification;
use App\Models\User;
use App\Models\UserRole;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('🌱 Seeding OmsHubz database...');

        // ── 1. Categories ─────────────────────────────────────────────
        $this->seedCategories();
        $this->command->info('  ✅ Categories');

        // ── 2. Admin User ─────────────────────────────────────────────
        $admin = $this->seedAdminUser();
        $this->command->info('  ✅ Admin user');

        // ── 3. Buyer Users ────────────────────────────────────────────
        $buyers = $this->seedBuyers(10);
        $this->command->info('  ✅ 10 buyer users');

        // ── 4. Seller Users ───────────────────────────────────────────
        $sellers = $this->seedSellers(8);
        $this->command->info('  ✅ 8 seller users');

        // ── 5. Products ───────────────────────────────────────────────
        $products = $this->seedProducts($sellers);
        $this->command->info('  ✅ 40 products');

        // ── 6. Orders & Reviews ───────────────────────────────────────
        $this->seedOrdersAndReviews($buyers, $sellers, $products);
        $this->command->info('  ✅ Orders & reviews');

        // ── 7. Conversations ──────────────────────────────────────────
        $this->seedConversations($buyers, $sellers, $products);
        $this->command->info('  ✅ Conversations & messages');

        // ── 8. Product Q&A ────────────────────────────────────────────
        $this->seedProductQna($products, $sellers);
        $this->command->info('  ✅ Product Q&A');

        $this->command->info('');
        $this->command->info('🎉 Database seeded successfully!');
        $this->command->info('');
        $this->command->table(
            ['Role', 'Email', 'Password'],
            [
                ['Admin',  'admin@omshubz.com',  'Admin@1234'],
                ['Seller', 'seller@omshubz.com', 'password'],
                ['Buyer',  'buyer@omshubz.com',  'password'],
            ]
        );
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function seedCategories(): void
    {
        $categories = [
            ['name' => 'Electronics',      'slug' => 'electronics',    'icon' => 'smartphone',  'subcategories' => ['Phones', 'Laptops', 'TVs', 'Cameras', 'Audio']],
            ['name' => 'Vehicles',         'slug' => 'vehicles',       'icon' => 'car',         'subcategories' => ['Cars', 'Motorcycles', 'Trucks', 'Buses', 'Boats']],
            ['name' => 'Fashion',          'slug' => 'fashion',        'icon' => 'shirt',       'subcategories' => ["Men's Wear", "Women's Wear", 'Shoes', 'Bags', 'Accessories']],
            ['name' => 'Home & Garden',    'slug' => 'home-garden',    'icon' => 'home',        'subcategories' => ['Furniture', 'Appliances', 'Decor', 'Bedding', 'Garden']],
            ['name' => 'Real Estate',      'slug' => 'real-estate',    'icon' => 'building',    'subcategories' => ['Houses', 'Apartments', 'Land', 'Commercial', 'Short Let']],
            ['name' => 'Jobs',             'slug' => 'jobs',           'icon' => 'briefcase',   'subcategories' => ['IT & Tech', 'Engineering', 'Sales', 'Healthcare', 'Education']],
            ['name' => 'Services',         'slug' => 'services',       'icon' => 'wrench',      'subcategories' => ['Repairs', 'Cleaning', 'Tutoring', 'Logistics', 'Beauty']],
            ['name' => 'Agriculture',      'slug' => 'agriculture',    'icon' => 'leaf',        'subcategories' => ['Crops', 'Livestock', 'Farm Equipment', 'Seeds', 'Poultry']],
            ['name' => 'Sports & Leisure', 'slug' => 'sports-leisure', 'icon' => 'dumbbell',    'subcategories' => ['Gym Equipment', 'Football', 'Cycling', 'Gaming', 'Outdoor']],
            ['name' => 'Kids & Baby',      'slug' => 'kids-baby',      'icon' => 'baby',        'subcategories' => ['Toys', 'Clothing', 'Strollers', 'Books', 'Baby Food']],
        ];

        foreach ($categories as $i => $cat) {
            Category::firstOrCreate(['slug' => $cat['slug']], [
                'id'            => (string) Str::uuid(),
                ...$cat,
                'description'   => "Browse and buy/sell {$cat['name']} on OmsHubz.",
                'sort_order'    => $i + 1,
                'is_active'     => true,
            ]);
        }
    }

    private function seedAdminUser(): User
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@omshubz.com'],
            [
                'id'        => (string) Str::uuid(),
                'password'  => Hash::make('Admin@1234'),
                'full_name' => 'OmsHubz Admin',
                'user_type' => 'seller',
                'email_verified_at' => now(),
            ]
        );

        $this->provisionUser($admin, isSeller: true, kycLevel: 3, planType: 'enterprise');
        UserRole::firstOrCreate(['user_id' => $admin->id, 'role' => 'admin']);

        return $admin;
    }

    private function seedBuyers(int $count): \Illuminate\Support\Collection
    {
        $buyers = collect();

        // Seeded buyer for testing
        $buyer = User::firstOrCreate(
            ['email' => 'buyer@omshubz.com'],
            [
                'id'        => (string) Str::uuid(),
                'password'  => Hash::make('password'),
                'full_name' => 'Test Buyer',
                'user_type' => 'buyer',
                'email_verified_at' => now(),
            ]
        );
        $this->provisionUser($buyer, isSeller: false, kycLevel: 1);
        $buyers->push($buyer);

        // Random buyers
        for ($i = 0; $i < $count - 1; $i++) {
            $user = User::factory()->buyer()->create();
            $this->provisionUser($user, isSeller: false, kycLevel: fake()->randomElement([0, 1, 2]));
            $buyers->push($user);
        }

        return $buyers;
    }

    private function seedSellers(int $count): \Illuminate\Support\Collection
    {
        $sellers = collect();

        // Seeded seller for testing
        $seller = User::firstOrCreate(
            ['email' => 'seller@omshubz.com'],
            [
                'id'        => (string) Str::uuid(),
                'password'  => Hash::make('password'),
                'full_name' => 'Test Seller',
                'user_type' => 'seller',
                'email_verified_at' => now(),
            ]
        );
        $this->provisionUser($seller, isSeller: true, kycLevel: 2, planType: 'standard');
        $sellers->push($seller);

        // Random sellers
        $plans = ['basic', 'standard', 'premium'];
        for ($i = 0; $i < $count - 1; $i++) {
            $user = User::factory()->seller()->create();
            $this->provisionUser($user, isSeller: true, kycLevel: 2, planType: fake()->randomElement($plans));
            $sellers->push($user);
        }

        return $sellers;
    }

    private function provisionUser(User $user, bool $isSeller = false, int $kycLevel = 0, string $planType = 'basic'): void
    {
        $user->profile()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'id'        => (string) Str::uuid(),
                'full_name' => $user->full_name,
                'user_type' => $user->user_type,
                'is_seller' => $isSeller,
                'location'  => fake()->randomElement(['Lagos', 'Abuja', 'Port Harcourt', 'Kano', 'Ibadan']),
                'phone'     => fake()->numerify('+234##########'),
            ]
        );

        $user->wallet()->firstOrCreate(
            ['user_id' => $user->id],
            ['id' => (string) Str::uuid(), 'balance' => fake()->randomFloat(2, 0, 100000), 'currency' => 'NGN']
        );

        $user->kycVerification()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'id'                     => (string) Str::uuid(),
                'email_verified'         => true,
                'phone_verified'         => $kycLevel >= 1,
                'phone_number'           => $kycLevel >= 1 ? fake()->numerify('+234##########') : null,
                'id_type'                => $kycLevel >= 2 ? fake()->randomElement(['nin', 'bvn', 'passport']) : null,
                'id_number'              => $kycLevel >= 2 ? fake()->numerify('###########') : null,
                'id_verification_status' => $kycLevel >= 2 ? 'approved' : 'pending',
                'id_verified_at'         => $kycLevel >= 2 ? now() : null,
                'kyc_level'              => $kycLevel,
            ]
        );

        $maxListings = match($planType) {
            'standard'   => 20,
            'premium'    => 50,
            'enterprise' => 9999,
            default      => 5,
        };

        $user->sellerPlan()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'id'               => (string) Str::uuid(),
                'plan_type'        => $planType,
                'max_listings'     => $maxListings,
                'listings_used'    => 0,
                'can_upload_docs'  => in_array($planType, ['standard', 'premium', 'enterprise']),
                'featured_listings'=> match($planType) { 'standard' => 3, 'premium' => 10, 'enterprise' => 50, default => 0 },
                'is_active'        => true,
                'activated_at'     => $planType !== 'basic' ? now() : null,
                'expires_at'       => $planType !== 'basic' && $planType !== 'enterprise' ? now()->addMonth() : null,
            ]
        );

        $user->sellerVerification()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'id'                 => (string) Str::uuid(),
                'email_verified'     => true,
                'phone_verified'     => $kycLevel >= 1,
                'id_verified'        => $kycLevel >= 2,
                'verification_level' => $isSeller && $kycLevel >= 2 ? 'verified' : 'basic',
                'trust_score'        => $isSeller ? fake()->numberBetween(40, 100) : 0,
                'badges'             => $isSeller && $kycLevel >= 2 ? ['verified_id', 'trusted_seller'] : [],
            ]
        );
    }

    private function seedProducts(\Illuminate\Support\Collection $sellers): \Illuminate\Support\Collection
    {
        $products = collect();
        $categories = ['electronics', 'vehicles', 'fashion', 'home-garden', 'agriculture', 'sports-leisure'];

        foreach ($sellers as $seller) {
            $count = fake()->numberBetween(3, 7);
            for ($i = 0; $i < $count; $i++) {
                $product = Product::factory()->create([
                    'seller_id' => $seller->id,
                    'category'  => fake()->randomElement($categories),
                ]);
                $products->push($product);
                $seller->sellerPlan->increment('listings_used');
            }
        }

        return $products;
    }

    private function seedOrdersAndReviews(
        \Illuminate\Support\Collection $buyers,
        \Illuminate\Support\Collection $sellers,
        \Illuminate\Support\Collection $products
    ): void {
        $completedOrders = collect();

        // Create 20 orders
        for ($i = 0; $i < 20; $i++) {
            $buyer   = $buyers->random();
            $product = $products->random();
            $seller  = $product->seller ?? $sellers->random();

            if ($buyer->id === $seller->id) continue;

            $status = fake()->randomElement(['completed', 'completed', 'completed', 'pending', 'cancelled']);

            $order = Order::create([
                'id'                => (string) Str::uuid(),
                'buyer_id'          => $buyer->id,
                'seller_id'         => $seller->id,
                'product_id'        => $product->id,
                'amount'            => $product->price,
                'status'            => $status,
                'payment_reference' => strtoupper(Str::random(16)),
            ]);

            if ($status === 'completed') {
                $completedOrders->push([$order, $buyer, $seller, $product]);
            }
        }

        // Product reviews for completed orders
        foreach ($completedOrders->take(12) as [$order, $buyer, $seller, $product]) {
            if (fake()->boolean(80)) {
                ProductReview::firstOrCreate(
                    ['order_id' => $order->id, 'reviewer_id' => $buyer->id],
                    [
                        'id'          => (string) Str::uuid(),
                        'product_id'  => $product->id,
                        'seller_id'   => $seller->id,
                        'rating'      => fake()->numberBetween(3, 5),
                        'review_text' => fake()->optional(0.7)->sentence(12),
                    ]
                );
            }

            if (fake()->boolean(60)) {
                SellerReview::firstOrCreate(
                    ['seller_id' => $seller->id, 'reviewer_id' => $buyer->id],
                    [
                        'id'          => (string) Str::uuid(),
                        'rating'      => fake()->numberBetween(3, 5),
                        'review_text' => fake()->optional(0.6)->sentence(10),
                    ]
                );
            }
        }
    }

    private function seedConversations(
        \Illuminate\Support\Collection $buyers,
        \Illuminate\Support\Collection $sellers,
        \Illuminate\Support\Collection $products
    ): void {
        for ($i = 0; $i < 8; $i++) {
            $buyer   = $buyers->random();
            $seller  = $sellers->random();
            $product = $products->random();

            if ($buyer->id === $seller->id) continue;

            $conv = Conversation::firstOrCreate(
                ['buyer_id' => $buyer->id, 'seller_id' => $seller->id, 'product_id' => $product->id],
                ['id' => (string) Str::uuid(), 'last_message_at' => now()]
            );

            // Add 3-8 messages per conversation
            $msgCount = fake()->numberBetween(3, 8);
            for ($j = 0; $j < $msgCount; $j++) {
                $sender = fake()->boolean() ? $buyer : $seller;
                Message::create([
                    'id'              => (string) Str::uuid(),
                    'conversation_id' => $conv->id,
                    'sender_id'       => $sender->id,
                    'content'         => fake()->sentence(fake()->numberBetween(4, 20)),
                    'read_at'         => fake()->boolean(70) ? now()->subMinutes(rand(1, 60)) : null,
                ]);
            }

            $conv->update(['last_message_at' => now()]);
        }
    }

    private function seedProductQna(\Illuminate\Support\Collection $products, \Illuminate\Support\Collection $sellers): void
    {
        $sampleQnas = [
            ['q' => 'Is this item still available?',           'a' => 'Yes, this item is currently available. Contact me to arrange a viewing.'],
            ['q' => 'Is the price negotiable?',                'a' => 'The price is slightly negotiable. Feel free to make an offer.'],
            ['q' => 'Do you offer delivery?',                  'a' => 'Yes, delivery is available within Lagos for a small fee. Nationwide delivery can be arranged via courier.'],
            ['q' => 'How old is this item?',                   'a' => 'The item is about 2 years old but has been well maintained.'],
            ['q' => 'Does it come with a warranty?',           'a' => 'Yes, there is 6 months seller warranty included.'],
            ['q' => 'Can I see it in person before buying?',   'a' => 'Absolutely. You can inspect the item before payment. Let\'s schedule a viewing.'],
            ['q' => 'What payment methods do you accept?',     'a' => 'Bank transfer, cash on delivery, and OmsHubz wallet payments are all accepted.'],
        ];

        foreach ($products->random(min(10, $products->count())) as $product) {
            $seller = $sellers->firstWhere('id', $product->seller_id) ?? $sellers->first();
            $count  = fake()->numberBetween(2, 4);

            foreach (array_slice($sampleQnas, 0, $count) as $i => $qna) {
                ProductQna::firstOrCreate(
                    ['product_id' => $product->id, 'question' => $qna['q']],
                    [
                        'id'                    => (string) Str::uuid(),
                        'seller_id'             => $seller->id,
                        'answer'                => $qna['a'],
                        'is_ai_generated'       => false,
                        'is_verified_by_seller' => true,
                        'is_approved'           => true,
                        'sort_order'            => $i,
                    ]
                );
            }
        }
    }
}
