<?php
/**
 * Plugin Name: Revistas Fixes
 * Description: Soluciones personalizadas para WooCommerce - Revistas
 * Version: 1.0
 * Author: Ramiro
 */

if (!defined('ABSPATH')) exit;
//"Si alguien intenta abrir este archivo directamente sin pasar por WordPress, cierra la puerta y no le muestres nada".

class Revistas_fixes {
    public static function init(){
        if(!class_exists('WooCommerce')) return;

        add_action('woocommerce_order_status_processing', [__CLASS__, 'completar_si_descargable'], 10,1);
        add_action('woocommerce_order_status_on-hold',    [__CLASS__, 'completar_si_descargable'], 10,1);
    }
    /*
    public static function completar_si_descargable($order_id){
        $order = wc_get_order($order_id);
        if(!$order) return;

        //Evitar bucle infinito si ya esta completado
        if($order->get_status() === 'completed') return;

        if($order->has_downloadable_item()) {
            wc_downloadable_product_permissions($order_id);
            $order->update_status('completed', 'Completado automaticamente por contener producto descargable.');
        }
    }
        */

    /* FUNCION QUE ACTIVA LA DESCARGA SI EL PEDIDO ES DIGITAL Y PARA LOS MIXTOS OTORGA PERMISOS DE DESCARGA SIN CAMBIAR EL ESTADO DEL PEDIDO, YA QUE EL DE ARRIBA
        AL PAGAR ACTIVA LA DESCARGA PERO RESTA UNA REVISTA DEL INVENTARIO COMO SI SE HUBIESE ENVIADO PERO NO SOLO SE HA COMPRADO
    */
    public static function completar_si_descargable($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;
        if ($order->get_status() === 'completed') return;
        if (!$order->has_downloadable_item()) return;

        //Comprobar si hay algun producto fisico pendiente de envio
        $tiene_fisico = false;
        foreach ($order->get_items() as $item) {
            $product = $item->get_product();
            if($product && !$product->is_virtual()) {
                $tiene_fisico = true;
                break;
            }
        }
        // Siempre otorgar permisos de descarga
        wc_downloadable_product_permissions($order_id);

        // Solo completar si NO necesita envío (puramente digital)
        if ($tiene_fisico) {
            // Mixto: otorgar descarga pero mantener estado para gestionar envío
            $order->add_order_note('Permisos de descarga otorgados automáticamente. Pendiente de envío físico.');
        } else {
            // Solo digital: completar automáticamente
            $order->add_order_note('Completado automáticamente: pedido solo digital.');
            $order->update_status('completed');
        }
    }
     
}

add_action('plugins_loaded',['Revistas_fixes', 'init']);

   
