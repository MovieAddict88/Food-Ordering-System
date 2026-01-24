package com.fooddelivery.activities;

import android.os.Bundle;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.fragment.app.Fragment;

import com.fooddelivery.R;
import com.fooddelivery.fragments.LoginFragment;
import com.fooddelivery.fragments.RegisterFragment;
import com.google.android.material.button.MaterialButton;
import com.google.android.material.button.MaterialButtonToggleGroup;

public class AuthActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_auth);

        MaterialButtonToggleGroup group = findViewById(R.id.toggleGroup);
        MaterialButton btnLogin = findViewById(R.id.btnLogin);
        MaterialButton btnRegister = findViewById(R.id.btnRegister);

        btnLogin.setChecked(true);
        show(new LoginFragment());

        group.addOnButtonCheckedListener((toggleGroup, checkedId, isChecked) -> {
            if (!isChecked) return;
            if (checkedId == R.id.btnLogin) {
                show(new LoginFragment());
            } else if (checkedId == R.id.btnRegister) {
                show(new RegisterFragment());
            }
        });
    }

    private void show(Fragment f) {
        getSupportFragmentManager().beginTransaction()
                .replace(R.id.authContainer, f)
                .commit();
    }
}
