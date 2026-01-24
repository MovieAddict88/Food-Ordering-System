package com.fooddelivery.activities;

import android.os.Bundle;
import android.widget.ArrayAdapter;
import android.widget.EditText;
import android.widget.Spinner;
import android.widget.Toast;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;

import com.fooddelivery.R;
import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.OrderCreateResponse;
import com.fooddelivery.models.CartItem;
import com.fooddelivery.utils.CartManager;
import com.fooddelivery.utils.CurrencyManager;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class CheckoutActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_checkout);

        EditText inputAddress = findViewById(R.id.inputAddress);
        EditText inputNotes = findViewById(R.id.inputNotes);
        EditText inputLat = findViewById(R.id.inputLat);
        EditText inputLng = findViewById(R.id.inputLng);

        Spinner spinnerPayment = findViewById(R.id.spinnerPayment);
        Spinner spinnerCurrency = findViewById(R.id.spinnerCurrency);

        String[] payments = new String[]{"cash", "stripe", "paypal", "paymaya", "gcash"};
        spinnerPayment.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, payments));

        String[] currencies = new String[]{"PHP", "USD", "EUR", "JPY"};
        spinnerCurrency.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, currencies));

        String cur = CurrencyManager.getCurrency(this);
        for (int i = 0; i < currencies.length; i++) {
            if (currencies[i].equals(cur)) {
                spinnerCurrency.setSelection(i);
                break;
            }
        }

        findViewById(R.id.btnPlaceOrder).setOnClickListener(v -> {
            Map<String, Object> body = new HashMap<>();
            body.put("restaurant_id", CartManager.getRestaurantId());
            body.put("branch_id", CartManager.getBranchId());
            body.put("delivery_address", inputAddress.getText().toString());
            body.put("delivery_lat", parseDouble(inputLat.getText().toString()));
            body.put("delivery_lng", parseDouble(inputLng.getText().toString()));
            body.put("notes", inputNotes.getText().toString());
            body.put("payment_method", spinnerPayment.getSelectedItem().toString());
            body.put("currency", spinnerCurrency.getSelectedItem().toString());

            List<Map<String, Object>> items = new ArrayList<>();
            for (CartItem ci : CartManager.getItems()) {
                Map<String, Object> it = new HashMap<>();
                it.put("menu_item_id", ci.menuItemId);
                it.put("qty", ci.qty);
                items.add(it);
            }
            body.put("items", items);

            ApiClient.service(this).createOrder("create", body).enqueue(new Callback<OrderCreateResponse>() {
                @Override
                public void onResponse(Call<OrderCreateResponse> call, Response<OrderCreateResponse> response) {
                    OrderCreateResponse res = response.body();
                    if (res == null || !res.ok) {
                        Toast.makeText(CheckoutActivity.this, res != null ? res.error : "Error", Toast.LENGTH_LONG).show();
                        return;
                    }
                    CartManager.clear();
                    Toast.makeText(CheckoutActivity.this, "Order placed: #" + res.data.order_id, Toast.LENGTH_LONG).show();
                    finish();
                }

                @Override
                public void onFailure(Call<OrderCreateResponse> call, Throwable t) {
                    Toast.makeText(CheckoutActivity.this, t.getMessage(), Toast.LENGTH_LONG).show();
                }
            });
        });
    }

    private double parseDouble(String v) {
        try {
            return Double.parseDouble(v);
        } catch (Exception e) {
            return 0;
        }
    }
}
