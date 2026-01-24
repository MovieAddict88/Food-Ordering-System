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
import com.fooddelivery.activities.OrderTrackingActivity;
import com.fooddelivery.adapters.OrdersAdapter;
import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.OrdersListResponse;
import com.fooddelivery.models.OrderSummary;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class OrdersFragment extends Fragment {

    private OrdersAdapter adapter;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        View v = inflater.inflate(R.layout.fragment_orders, container, false);

        RecyclerView recycler = v.findViewById(R.id.recycler);
        adapter = new OrdersAdapter(this::open);
        recycler.setAdapter(adapter);

        load();

        return v;
    }

    private void load() {
        ApiClient.service(requireContext()).orders("list", 1, 50).enqueue(new Callback<OrdersListResponse>() {
            @Override
            public void onResponse(Call<OrdersListResponse> call, Response<OrdersListResponse> response) {
                OrdersListResponse res = response.body();
                if (res == null || !res.ok) {
                    Toast.makeText(requireContext(), res != null ? res.error : "Error", Toast.LENGTH_LONG).show();
                    return;
                }
                adapter.setItems(res.data != null ? res.data.orders : null);
            }

            @Override
            public void onFailure(Call<OrdersListResponse> call, Throwable t) {
                Toast.makeText(requireContext(), t.getMessage(), Toast.LENGTH_LONG).show();
            }
        });
    }

    private void open(OrderSummary o) {
        Intent i = new Intent(requireContext(), OrderTrackingActivity.class);
        i.putExtra(OrderTrackingActivity.EXTRA_ORDER_ID, o.id);
        startActivity(i);
    }
}
