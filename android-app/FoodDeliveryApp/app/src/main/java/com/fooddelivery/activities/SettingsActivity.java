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
import com.fooddelivery.utils.BackendConfig;
import com.fooddelivery.utils.CurrencyManager;

public class SettingsActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_settings);

        EditText inputBackend = findViewById(R.id.inputBackendUrl);
        Spinner spinnerCurrency = findViewById(R.id.spinnerCurrency);

        inputBackend.setText(BackendConfig.getBaseUrl(this));

        String[] currencies = new String[]{"PHP", "USD", "EUR", "JPY"};
        spinnerCurrency.setAdapter(new ArrayAdapter<>(this, android.R.layout.simple_spinner_dropdown_item, currencies));

        String cur = CurrencyManager.getCurrency(this);
        for (int i = 0; i < currencies.length; i++) {
            if (currencies[i].equals(cur)) {
                spinnerCurrency.setSelection(i);
                break;
            }
        }

        findViewById(R.id.btnSave).setOnClickListener(v -> {
            BackendConfig.setBaseUrl(this, inputBackend.getText().toString());
            CurrencyManager.setCurrency(this, spinnerCurrency.getSelectedItem().toString());
            ApiClient.reset();
            Toast.makeText(this, "Saved", Toast.LENGTH_SHORT).show();
            finish();
        });
    }
}
