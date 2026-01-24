package com.fooddelivery.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.bumptech.glide.Glide;
import com.fooddelivery.R;
import com.fooddelivery.models.Restaurant;

import java.util.ArrayList;
import java.util.List;

public class RestaurantsAdapter extends RecyclerView.Adapter<RestaurantsAdapter.VH> {

    public interface Listener {
        void onRestaurantClicked(Restaurant r);
    }

    private final List<Restaurant> items = new ArrayList<>();
    private final Listener listener;

    public RestaurantsAdapter(Listener listener) {
        this.listener = listener;
    }

    public void setItems(List<Restaurant> list) {
        items.clear();
        if (list != null) items.addAll(list);
        notifyDataSetChanged();
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_restaurant, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        Restaurant r = items.get(position);
        holder.txtName.setText(r.name);
        holder.txtAddress.setText(r.address);
        holder.itemView.setOnClickListener(v -> listener.onRestaurantClicked(r));

        String imgUrl = r.image_url != null && !r.image_url.trim().isEmpty() ? r.image_url : r.image_path;
        if (imgUrl != null && !imgUrl.trim().isEmpty()) {
            Glide.with(holder.img.getContext()).load(imgUrl).centerCrop().into(holder.img);
        } else {
            holder.img.setImageResource(android.R.drawable.ic_menu_gallery);
        }
    }

    @Override
    public int getItemCount() {
        return items.size();
    }

    static class VH extends RecyclerView.ViewHolder {
        ImageView img;
        TextView txtName;
        TextView txtAddress;

        VH(@NonNull View itemView) {
            super(itemView);
            img = itemView.findViewById(R.id.img);
            txtName = itemView.findViewById(R.id.txtName);
            txtAddress = itemView.findViewById(R.id.txtAddress);
        }
    }
}
