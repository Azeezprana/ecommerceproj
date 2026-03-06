<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('products', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('master_product_id')->nullable();
            $table->string('added_by')->nullable();
            $table->bigInteger('user_id')->nullable();
            $table->string('name', 100)->nullable();
            $table->string('slug', 120)->nullable();
            $table->string('product_type', 20)->default('physical');
            $table->string('category_ids', 255)->nullable();
            $table->string('category_id')->nullable();
            $table->string('sub_category_id')->nullable();
            $table->string('sub_sub_category_id')->nullable();
            $table->bigInteger('brand_id')->nullable();
            $table->string('unit')->nullable();
            $table->integer('min_qty')->default(1);
            $table->boolean('refundable')->default(true);
            $table->string('digital_product_type', 30)->nullable();
            $table->string('digital_file_ready')->nullable();
            $table->longText('images')->nullable();
            $table->text('color_image');
            $table->string('thumbnail', 255)->nullable();
            $table->string('featured', 255)->nullable();
            $table->string('flash_deal', 255)->nullable();
            $table->string('video_provider', 30)->nullable();
            $table->string('video_url', 150)->nullable();
            $table->string('colors', 150)->nullable();
            $table->boolean('variant_product')->default(false);
            $table->string('attributes', 255)->nullable();
            $table->text('choice_options')->nullable();
            $table->text('variation')->nullable();
            $table->boolean('published')->default(false);
            $table->double('unit_price')->default(0);
            $table->double('purchase_price')->default(0);
            $table->double('mrp_price')->default(0);
            $table->string('tax')->default('0.00');
            $table->string('tax_type', 80)->nullable();
            $table->string('tax_model', 20)->default('exclude');
            $table->string('discount')->default('0.00');
            $table->string('discount_type', 80)->nullable();
            $table->integer('current_stock')->nullable();
            $table->integer('minimum_order_qty')->default(1);
            $table->integer('max_order_qty')->default(0);
            $table->text('details')->nullable();
            $table->boolean('free_shipping')->default(false);
            $table->string('attachment')->nullable();
            $table->timestamps();
            $table->boolean('status')->default(true);
            $table->boolean('featured_status')->default(true);
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->string('meta_image')->nullable();
            $table->boolean('request_status')->default(false);
            $table->string('denied_note')->nullable();
            $table->double('shipping_cost', 8, 2)->nullable()->default(0);
            $table->boolean('multiply_qty')->nullable();
            $table->tinyInteger('free_product_status')->nullable()->default(0);
            $table->double('temp_shipping_cost', 8, 2)->nullable();
            $table->boolean('is_shipping_cost_updated')->nullable();
            $table->string('code')->nullable();
            $table->double('prev_unit_price')->default(0);
            $table->double('prev_purchase_price')->default(0);
            $table->double('prev_mrp_price')->default(0);
            $table->double('cost_price')->nullable();
            $table->integer('branch_id')->nullable()->default(1);
            $table->string('loc_code', 155)->nullable();
            $table->string('loc_name', 255)->nullable();
            $table->boolean('subscribe_status')->default(false);
            $table->integer('maximum_no_of_qty')->nullable()->default(0);
            $table->integer('duration_of_max_no_of_qty')->nullable()->default(0);
            $table->longText('latest_ean_number')->nullable();
            $table->longText('customer_views')->nullable();
            $table->tinyInteger('replaceable_or_exchangeable')->default(0);
            $table->tinyInteger('refundable_status')->default(0);
            $table->bigInteger('unit_value')->default(1);
            $table->double('acp')->default(0);
            $table->double('cess_percentage')->default(0);
            $table->double('additional_cess_value')->default(0);
            $table->string('ean_code', 50)->nullable();
            $table->string('hsn_code', 50)->nullable();
            $table->tinyInteger('gift_status')->default(0);
            $table->longText('bought_together_products')->nullable();
            $table->string('origin', 255)->nullable();
            $table->string('short_description', 255)->nullable();
            $table->string('nrtc_skucode', 22)->nullable();
            $table->longText('resolved_discount_json')->nullable();
            $table->integer('maximum_order_qty')->default(1);

            $table->index(['branch_id', 'status', 'id'], 'idx_products_branch_status');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('products');
    }
};
