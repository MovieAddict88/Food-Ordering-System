package com.fooddelivery.fragments;

import android.content.Intent;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;
import androidx.recyclerview.widget.RecyclerView;

import com.fooddelivery.R;
import com.fooddelivery.activities.RestaurantDetailActivity;
import com.fooddelivery.adapters.RestaurantsAdapter;
import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.RestaurantsListResponse;
import com.fooddelivery.models.Restaurant;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class RestaurantsFragment extends Fragment {

    private RestaurantsAdapter adapter;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        View v = inflater.inflate(R.layout.fragment_restaurants, container, false);

        RecyclerView recycler = v.findViewById(R.id.recycler);
        adapter = new RestaurantsAdapter(this::open);
        recycler.setAdapter(adapter);

        load();

        return v;
    }

    private void load() {
        ApiClient.service(requireContext()).restaurants("list", 1, 50).enqueue(new Callback<RestaurantsListResponse>() {
            @Override
            public void onResponse(Call<RestaurantsListResponse> call, Response<RestaurantsListResponse> response) {
                RestaurantsListResponse res = response.body();
                if (res == null || !res.ok) {
                    Toast.makeText(requireContext(), res != null ? res.error : "Error", Toast.LENGTH_LONG).show();
                    return;
                }
                adapter.setItems(res.data != null ? res.data.restaurants : null);
            }

            @Override
            public void onFailure(Call<RestaurantsListResponse> call, Throwable t) {
                Toast.makeText(requireContext(), t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }

    private void open(Restaurant r) {
        Intent i = new Intent(requireContext(), RestaurantDetailActivity.class);
        i.putExtra(RestaurantDetailActivity.EXTRA_RESTAURANT_ID, r.id);
        startActivity(i);
    }
}
