package com.fooddelivery.activities;

import android.content.Intent;
import android.os.Bundle;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.RecyclerView;

import com.fooddelivery.R;
import com.fooddelivery.adapters.CartAdapter;
import com.fooddelivery.utils.CartManager;

public class CartActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_cart);

        RecyclerView recycler = findViewById(R.id.recycler);
        CartAdapter adapter = new CartAdapter();
        recycler.setAdapter(adapter);
        adapter.setItems(CartManager.getItems());

        findViewById(R.id.btnCheckout).setOnClickListener(v -> startActivity(new Intent(this, CheckoutActivity.class)));
    }
}
