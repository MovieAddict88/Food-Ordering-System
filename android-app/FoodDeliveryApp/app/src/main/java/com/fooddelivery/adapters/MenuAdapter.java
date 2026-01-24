package com.fooddelivery.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.fooddelivery.R;
import com.fooddelivery.models.MenuItem;
import com.fooddelivery.utils.PriceFormatter;

import java.util.ArrayList;
import java.util.List;

public class MenuAdapter extends RecyclerView.Adapter<MenuAdapter.VH> {

    public interface Listener {
        void onAdd(MenuItem item);
    }

    private final List<MenuItem> items = new ArrayList<>();
    private final Listener listener;

    public MenuAdapter(Listener listener) {
        this.listener = listener;
    }

    public void setItems(List<MenuItem> list) {
        items.clear();
        if (list != null) items.addAll(list);
        notifyDataSetChanged();
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_menu_item, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        MenuItem it = items.get(position);
        holder.txtName.setText(it.name);
        holder.txtPrice.setText(PriceFormatter.format(it.currency == null ? "PHP" : it.currency, it.price));
        holder.btnAdd.setOnClickListener(v -> listener.onAdd(it));
    }

    @Override
    public int getItemCount() {
        return items.size();
    }

    static class VH extends RecyclerView.ViewHolder {
        TextView txtName;
        TextView txtPrice;
        View btnAdd;

        VH(@NonNull View itemView) {
            super(itemView);
            txtName = itemView.findViewById(R.id.txtName);
            txtPrice = itemView.findViewById(R.id.txtPrice);
            btnAdd = itemView.findViewById(R.id.btnAdd);
        }
    }
}
