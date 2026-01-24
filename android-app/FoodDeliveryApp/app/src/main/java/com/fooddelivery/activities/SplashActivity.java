package com.fooddelivery.activities;

import android.content.Intent;
import android.os.Bundle;

import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.work.ExistingPeriodicWorkPolicy;
import androidx.work.PeriodicWorkRequest;
import androidx.work.WorkManager;

import com.fooddelivery.R;
import com.fooddelivery.utils.NotificationPollWorker;
import com.fooddelivery.utils.SessionManager;

import java.util.concurrent.TimeUnit;

public class SplashActivity extends AppCompatActivity {

    @Override
    protected void onCreate(@Nullable Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_splash);

        PeriodicWorkRequest req = new PeriodicWorkRequest.Builder(NotificationPollWorker.class, 15, TimeUnit.MINUTES)
                .build();
        WorkManager.getInstance(getApplicationContext())
                .enqueueUniquePeriodicWork("fds_notifications", ExistingPeriodicWorkPolicy.UPDATE, req);

        String token = SessionManager.getToken(this);
        Intent next = token == null ? new Intent(this, AuthActivity.class) : new Intent(this, MainActivity.class);
        startActivity(next);
        finish();
    }
}
