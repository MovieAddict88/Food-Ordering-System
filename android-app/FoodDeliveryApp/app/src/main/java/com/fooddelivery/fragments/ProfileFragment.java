package com.fooddelivery.fragments;

import android.content.Intent;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;

import com.fooddelivery.R;
import com.fooddelivery.activities.AuthActivity;
import com.fooddelivery.activities.SettingsActivity;
import com.fooddelivery.utils.SessionManager;

public class ProfileFragment extends Fragment {

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        View v = inflater.inflate(R.layout.fragment_profile, container, false);

        v.findViewById(R.id.btnSettings).setOnClickListener(btn -> {
            startActivity(new Intent(requireContext(), SettingsActivity.class));
        });

        v.findViewById(R.id.btnLogout).setOnClickListener(btn -> {
            SessionManager.clear(requireContext());
            Intent i = new Intent(requireContext(), AuthActivity.class);
            startActivity(i);
            requireActivity().finish();
        });

        return v;
    }
}
