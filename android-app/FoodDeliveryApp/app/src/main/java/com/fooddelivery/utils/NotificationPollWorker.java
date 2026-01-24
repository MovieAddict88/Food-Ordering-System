package com.fooddelivery.utils;

import android.content.Context;
import android.content.SharedPreferences;

import androidx.annotation.NonNull;
import androidx.work.Worker;
import androidx.work.WorkerParameters;

import com.fooddelivery.api.ApiClient;
import com.fooddelivery.api.dto.NotificationsResponse;

import java.util.HashMap;
import java.util.List;
import java.util.Map;

import retrofit2.Response;

public class NotificationPollWorker extends Worker {

    private static final String PREFS = "fds_prefs";
    private static final String KEY_LAST_NOTIFICATION_ID = "last_notification_id";

    public NotificationPollWorker(@NonNull Context context, @NonNull WorkerParameters params) {
        super(context, params);
    }

    @NonNull
    @Override
    public Result doWork() {
        String token = SessionManager.getToken(getApplicationContext());
        if (token == null || token.trim().isEmpty()) {
            return Result.success();
        }

        SharedPreferences sp = getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        int sinceId = sp.getInt(KEY_LAST_NOTIFICATION_ID, 0);

        try {
            Response<NotificationsResponse> resp = ApiClient.service(getApplicationContext())
                    .notifications("list", sinceId, 20)
                    .execute();

            NotificationsResponse body = resp.body();
            if (!resp.isSuccessful() || body == null || !body.ok || body.data == null) {
                return Result.success();
            }

            List<NotificationsResponse.NotificationItem> list = body.data.notifications;
            if (list == null || list.isEmpty()) {
                return Result.success();
            }

            int maxId = sinceId;
            for (NotificationsResponse.NotificationItem n : list) {
                if (n.id > maxId) maxId = n.id;
                NotificationHelper.show(getApplicationContext(), n.id, n.title, n.body);
            }

            sp.edit().putInt(KEY_LAST_NOTIFICATION_ID, maxId).apply();

            Map<String, Object> mark = new HashMap<>();
            int[] ids = new int[list.size()];
            for (int i = 0; i < list.size(); i++) {
                ids[i] = list.get(i).id;
            }
            mark.put("ids", ids);
            ApiClient.service(getApplicationContext()).markNotificationsRead("mark_read", mark).execute();

            return Result.success();
        } catch (Exception e) {
            return Result.retry();
        }
    }
}
