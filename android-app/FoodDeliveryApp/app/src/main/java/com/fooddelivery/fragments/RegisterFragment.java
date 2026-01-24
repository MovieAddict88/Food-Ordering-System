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

import com.fooddelivery.R;
import com.fooddelivery.activities.MainActivity;
import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.AuthResponse;
import com.fooddelivery.utils.SessionManager;
import com.google.android.material.textfield.TextInputEditText;

import java.util.HashMap;
import java.util.Map;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class RegisterFragment extends Fragment {

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        View v = inflater.inflate(R.layout.fragment_register, container, false);

        TextInputEditText inputName = v.findViewById(R.id.inputName);
        TextInputEditText inputEmail = v.findViewById(R.id.inputEmail);
        TextInputEditText inputPhone = v.findViewById(R.id.inputPhone);
        TextInputEditText inputPassword = v.findViewById(R.id.inputPassword);

        v.findViewById(R.id.btnSubmit).setOnClickListener(btn -> {
            Map<String, Object> body = new HashMap<>();
            body.put("name", String.valueOf(inputName.getText()));
            body.put("email", String.valueOf(inputEmail.getText()));
            body.put("phone", String.valueOf(inputPhone.getText()));
            body.put("password", String.valueOf(inputPassword.getText()));

            ApiClient.service(requireContext()).auth("register", body).enqueue(new Callback<AuthResponse>() {
                @Override
                public void onResponse(Call<AuthResponse> call, Response<AuthResponse> response) {
                    AuthResponse res = response.body();
                    if (res == null || !res.ok) {
                        Toast.makeText(requireContext(), res != null ? res.error : "Register failed", Toast.LENGTH_LONG).show();
                        return;
                    }

                    SessionManager.saveToken(requireContext(), res.data.token);
                    Intent i = new Intent(requireContext(), MainActivity.class);
                    startActivity(i);
                    requireActivity().finish();
                }

                @Override
                public void onFailure(Call<AuthResponse> call, Throwable t) {
                    Toast.makeText(requireContext(), t.getMessage(), Toast.LENGTH_LONG).show();
                }
            });
        });

        return v;
    }
}
