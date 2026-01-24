package com.fooddelivery.utils;

import java.text.NumberFormat;
import java.util.Currency;
import java.util.Locale;

public final class PriceFormatter {
    private PriceFormatter() {}

    public static String format(String currencyCode, double amount) {
        try {
            NumberFormat nf = NumberFormat.getCurrencyInstance(Locale.getDefault());
            nf.setCurrency(Currency.getInstance(currencyCode));
            return nf.format(amount);
        } catch (Exception e) {
            String symbol = "PHP".equals(currencyCode) ? "₱" : currencyCode;
            return symbol + " " + String.format(Locale.getDefault(), "%.2f", amount);
        }
    }
}
