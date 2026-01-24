package com.fooddelivery.activities;

import android.content.Intent;
import android.os.Bundle;
import android.widget.Toast;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.RecyclerView;

import com.fooddelivery.R;
import com.fooddelivery.adapters.MenuAdapter;
import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.RestaurantDetailResponse;
import com.fooddelivery.models.Branch;
import com.fooddelivery.models.MenuItem;
import com.fooddelivery.utils.CartManager;

import java.util.List;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class RestaurantDetailActivity extends AppCompatActivity {

    public static final String EXTRA_RESTAURANT_ID = "restaurant_id";

    private int restaurantId;
    private int branchId;
    private MenuAdapter adapter;

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_restaurant_detail);

        restaurantId = getIntent().getIntExtra(EXTRA_RESTAURANT_ID, 0);

        RecyclerView recycler = findViewById(R.id.recyclerMenu);
        adapter = new MenuAdapter(item -> {
            CartManager.add(item);
            Toast.makeText(this, "Added to cart", Toast.LENGTH_SHORT).show();
        });
        recycler.setAdapter(adapter);

        findViewById(R.id.btnCart).setOnClickListener(v -> startActivity(new Intent(this, CartActivity.class)));

        load();
    }

    private void load() {
        ApiClient.service(this).restaurantDetail("detail", restaurantId).enqueue(new Callback<RestaurantDetailResponse>() {
            @Override
            public void onResponse(Call<RestaurantDetailResponse> call, Response<RestaurantDetailResponse> response) {
                RestaurantDetailResponse body = response.body();
                if (body == null || !body.ok) {
                    Toast.makeText(RestaurantDetailActivity.this, body != null ? body.error : "Error", Toast.LENGTH_LONG).show();
                    return;
                }

                if (body.data != null && body.data.restaurant != null) {
                    setTitle(body.data.restaurant.name);
                }

                branchId = pickBranch(body.data != null ? body.data.branches : null);
                CartManager.setRestaurantContext(restaurantId, branchId);

                adapter.setItems(body.data != null ? body.data.menu_items : null);
            }

            @Override
            public void onFailure(Call<RestaurantDetailResponse> call, Throwable t) {
                Toast.makeText(RestaurantDetailActivity.this, t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }

    private int pickBranch(List<Branch> branches) {
        if (branches == null || branches.isEmpty()) {
            return 0;
        }
        return branches.get(0).id;
    }
}
