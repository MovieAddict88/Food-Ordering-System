package com.fooddelivery.adapters;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import com.fooddelivery.R;
import com.fooddelivery.models.OrderSummary;
import com.fooddelivery.utils.PriceFormatter;

import java.util.ArrayList;
import java.util.List;

public class OrdersAdapter extends RecyclerView.Adapter<OrdersAdapter.VH> {

    public interface Listener {
        void onOrderClicked(OrderSummary o);
    }

    private final List<OrderSummary> items = new ArrayList<>();
    private final Listener listener;

    public OrdersAdapter(Listener listener) {
        this.listener = listener;
    }

    public void setItems(List<OrderSummary> list) {
        items.clear();
        if (list != null) items.addAll(list);
        notifyDataSetChanged();
    }

    @NonNull
    @Override
    public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_order, parent, false);
        return new VH(v);
    }

    @Override
    public void onBindViewHolder(@NonNull VH holder, int position) {
        OrderSummary o = items.get(position);
        holder.txtTitle.setText("#" + o.id + " • " + (o.restaurant_name == null ? "" : o.restaurant_name));
        holder.txtSubtitle.setText(o.status + " • " + PriceFormatter.format(o.currency == null ? "PHP" : o.currency, o.total));
        holder.itemView.setOnClickListener(v -> listener.onOrderClicked(o));
    }

    @Override
    public int getItemCount() {
        return items.size();
    }

    static class VH extends RecyclerView.ViewHolder {
        TextView txtTitle;
        TextView txtSubtitle;

        VH(@NonNull View itemView) {
            super(itemView);
            txtTitle = itemView.findViewById(R.id.txtTitle);
            txtSubtitle = itemView.findViewById(R.id.txtSubtitle);
        }
    }
}
