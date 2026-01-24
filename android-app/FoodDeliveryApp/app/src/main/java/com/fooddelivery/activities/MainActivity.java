package com.fooddelivery.activities;

import android.os.Bundle;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.fragment.app.Fragment;

import com.fooddelivery.R;
import com.fooddelivery.fragments.OrdersFragment;
import com.fooddelivery.fragments.ProfileFragment;
import com.fooddelivery.fragments.RestaurantsFragment;
import com.google.android.material.bottomnavigation.BottomNavigationView;

public class MainActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        BottomNavigationView nav = findViewById(R.id.bottomNav);
        nav.setOnItemSelectedListener(item -> {
            if (item.getItemId() == R.id.nav_restaurants) {
                swap(new RestaurantsFragment());
                return true;
            }
            if (item.getItemId() == R.id.nav_orders) {
                swap(new OrdersFragment());
                return true;
            }
            if (item.getItemId() == R.id.nav_profile) {
                swap(new ProfileFragment());
                return true;
            }
            return false;
        });

        nav.setSelectedItemId(R.id.nav_restaurants);
    }

    private void swap(Fragment fragment) {
        getSupportFragmentManager().beginTransaction()
                .replace(R.id.mainContainer, fragment)
                .commit();
    }
}
