<?php
/*
Plugin Name: Nochex (CP-ApplePay) for Woocommerce
Plugin URI: https://github.com/NochexDevTeam/WooCommerce
Description: Accept Apple Pay Payments in Woocommerce with Nochex.
Version: 1.5
Author: Nochex Ltd
License: GPL2
*/
if ( in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
 
add_action('plugins_loaded', 'woocommerce_nochex_init', 0);
function woocommerce_nochex_init() {


class wc_nochexapppay extends WC_Payment_Gateway {


    public function __construct() { 
		global $woocommerce;
	
		$this->id				= 'nochexapppay';
		//$this->icon 			=  plugins_url('images/Apple_Pay_Mark_RGB_041619.png', __FILE__ );
		$this->has_fields 		= false;
		$this->method_title     = __( 'Nochex Apple Pay', 'woocommerce' );
		$this->method_description = 'Allow shoppers to checkout with Apple Pay';
		// Load the form fields.
		$this->init_form_fields();		
		// Load the settings.

		
		// Define user set variables
		$this->title 			         = 'Pay with Apple Pay (Nochex)';  
		
		// Actions
		// Update admin options
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
    	
		// APC Handler
		add_action( 'woocommerce_api_wc_nochexapppay', array( $this, 'apc' ) );
		
		// Success Page		
		add_action('woocommerce_thankyou_nochexapppay', array( $this, 'receipt_page'));

		add_action('woocommerce_order_button_text', array($this, 'updatePay'));

		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'plugin_action_links' ) );
    } 	

	function debug_log( $debugMsg ) {
		$log = new WC_Logger();
		$log->add( 'Nochex Apple Pay Log', $debugMsg );
		}

	/**
	 * checks if user has IOS device at checkout, hides Apple pay option if they have any other devices
	 */
	public function updatePay( $order_button_text ) {

		global $post, $woocommerce;

		$useragent = $_SERVER['HTTP_USER_AGENT'];
		$gtAmount = WC()->session->get('cart_totals');

		if(strstr($_SERVER['HTTP_USER_AGENT'],'iPhone') || strstr($_SERVER['HTTP_USER_AGENT'],'iPad')) {

		?>
			<script id="removeScr">
				var myEle = document.getElementById("NCXlowAmt");
				if(myEle){
					myEle.remove();
				}
				document.getElementById("removeScr").remove();		
			</script>
				
		<?php

		if( $gtAmount["total"] > 0 && $gtAmount["total"] < 0.50) {
		?>
			<style id="NCXlowAmt">
				.payment_method_nochexapppay {
					display:none;
				}
			</style>
		<?php
		} else {
		?>
			<script id="removeScr">
				var myEle = document.getElementById("NCXlowAmt");
				if(myEle){
					myEle.remove();
				}
				document.getElementById("removeScr").remove();		
			</script>
		<?php
		}

		} else { 
		?>
			<style id="NCXlowAmt">
				.payment_method_nochexapppay {
					display:none;
				}
			</style>
		<?php

		}
		return $order_button_text;

	}



	public function settings_fields( $merge = false ) {
        $settings = [];
		$settings['general'] = [
			'title' => 'Nochex Apple Pay (CopyPay)',
			'description'=>'<p>General settings</p>',
			'fields'=> [
				'enabled' => [
					'title' => 'Enable/Disable',
					'label' => 'Enable Apple Pay Payments',
					'type' => 'checkbox',
					'description' => '',
					'default' => 'no',
					'class' => 'wppd-ui-toggle',
				],
				'merchantName' => [
					'title' => 'Merchant Name',
					'type' => 'text',
					'class' => '',
					'description' => 'This controls the Label text during the Apple Pay Payment overlay.',
					'default' => 'Your Company Name',
					'desc_tip' => true,
				],
				'entityId' => [
					'title' => 'Entity Id <b style="color: green">(LIVE)</b>',
					'type' => 'text',
					'class' => '',
					'description' => 'Enabled channel for live card payments. Provided by Nochex.',
					'default' => '',
					'desc_tip' => true,
				],
				'accessToken' => [
					'title' => 'Access Token <b style="color: green">(LIVE)</b>',
					'type' => 'text',
					'class' => '',
					'description' => 'Enabled token for live card payments. Provided by Nochex.',
					'default' => '',
					'desc_tip' => true,
				],
			]
		];    

        if( $merge === true ){
            $retArr = [];
            foreach( $settings as $subSettings ){
                if( count( $subSettings ) > 0 ){
                    if( isset( $subSettings['fields'] ) ){
                        if( count( $subSettings['fields'] ) > 0 ){
                            $retArr = array_merge( $retArr, $subSettings['fields'] );
                        }
                    }
                }
            }
            return $retArr;
        }
        return $settings;
    }

    /*
     * Function to initialization of setting fields for different tabs
     */
    public function init_form_fields(){
        $this->form_fields = $this->settings_fields(true);
    }

	
	public function plugin_action_links( $links ) {
        $plugin_links = array(
            '<a href="admin.php?page=wc-settings&tab=checkout&section='.$this->id.'">' . 'Settings' . '</a>',
        );
        return array_merge( $plugin_links, $links );
    }

	// End admin_options()
	/**
	 * receipt_page
	**/
	function receipt_page( $order ) {
		
		$checkSuccess = esc_html($_REQUEST["finished"]);		
		$successVal = sanitize_text_field($_REQUEST["finished"]);
		
		session_start();


		?>
			<style>
			p.woocommerce-notice, p.woocommerce-thankyou-order-received, p.woocommerce-notice-success {
				display:none !important;
			}

			table.woocommerce-table--order-details >tfoot {
				display: none !important;
			}
			</style>
		<?php


		if ($successVal == "1") {
		
		 ?>
		
		 	<script>
		 	jQuery('#ncxPend').remove();
		 	</script>
		
		 <?php
				
		$url = "https://eu-prod.oppwa.com/v1/checkouts/".$_REQUEST["id"]."/payment";
					$url .= "?entityId=".$this->get_option('entityId')."";

		$ch = curl_init();
		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization:Bearer '.$this->get_option('accessToken').'')); 
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'GET');
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);// this should be set to true in production
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		$responseData = curl_exec($ch);
		if(curl_errno($ch)) {
			return curl_error($ch);
		}
		curl_close($ch); 
		
				
		$responseData = json_decode($responseData);
		
		$this->debug_log("Response ID: " . $responseData->id . ", Order ID: " . $order . ", Response Code: " . $responseData->result->code . ", Response Description: " . $responseData->result->description );

				
			if ( $responseData->result->code == "000.000.000"){
				
				$_SESSION['TransMsg'] = "Your payment was successful.";

		 			echo '<h1 style="color:green;"> <strong>' .  $_SESSION["TransMsg"] . '</strong></h1>';				
		 		} else {
					if ( $responseData->result->code == "200.300.404"){
						echo '<h1 style="color:green;"><strong>' .  $_SESSION["TransMsg"] . '</strong></h1>';
					} else {
						$_SESSION['TransMsg'] = "Your payment was declined.";
						echo '<h1 style="color:red;"> <strong>' .  $_SESSION["TransMsg"] . '</strong></h1>';
					}
				
		 		}
			
			} else {
				?>
				
				<script>
				jQuery('.wc-block-order-confirmation-status').after('<div id="ncxPend" style="max-width:inherit"><h1 style="text-align:left">Payment Summary</h1><p style="text-align:left">Please complete your payment</p></div>');
				</script>
				
				<?php
				echo $this->generate_nochex_form($order);
			}
			
			
		
	}
	
	/**
	* Generated Nochex Payment Form 
	*/
	private function generate_nochex_form( $order_id ) {	
	
		global $woocommerce;		
		$orders = new WC_Order( $order_id );	

		$item_loop = 0;		
		$description = '';		
		
		if ( sizeof( $orders->get_items() ) > 0 ) {
		foreach ( $orders->get_items() as $item ) {
			if ( $item['qty'] ) {
				$item_loop++;
				$item_name = $item['name'];
				$item_meta = new WC_Order_Item_Product( $item['item_meta'] );
				$filterName = filter_var($item['name'], FILTER_SANITIZE_SPECIAL_CHARS, FILTER_FLAG_STRIP_HIGH | FILTER_FLAG_STRIP_LOW);
				$filterName = str_replace('|', ',', $filterName);
				$filterName = str_replace('&', ',', $filterName);
				if ($orders->get_prices_include_tax() == 1) {
					$taxing = $orders->get_item_total( $item, true );
				} else {
					$taxing = $orders->get_line_tax( $item, false) + $orders->get_item_total( $item, false );
				}
				/* Description */
				$description .= $filterName .", qty ordered " . $item['qty'] . "";		
			}
		}
	}
	
			
	/* Sanitize Input */
	$billing_first_name = sanitize_text_field($orders->get_billing_first_name());
	$billing_last_name = sanitize_text_field($orders->get_billing_last_name());
	$billing_address_line_1 = sanitize_text_field($orders->get_billing_address_1());
	$billing_address_line_2 = sanitize_text_field($orders->get_billing_address_2());
	$billing_city = sanitize_text_field($orders->get_billing_city());
	$billing_country = sanitize_text_field($orders->get_billing_country());
	$billing_postcode = sanitize_text_field($orders->get_billing_postcode());

	$shipping_first_name = sanitize_text_field($orders->get_shipping_first_name());
	$shipping_last_name = sanitize_text_field($orders->get_shipping_last_name());
	$shipping_address_line_1 = sanitize_text_field($orders->get_shipping_address_1());
	$shipping_address_line_2 = sanitize_text_field($orders->get_shipping_address_2());
	$shipping_city = sanitize_text_field($orders->get_shipping_city());
	$shipping_country = sanitize_text_field($orders->get_shipping_country());
	$shipping_postcode = sanitize_text_field($orders->get_shipping_postcode());

	$contact_number = sanitize_text_field($orders->get_billing_phone());
	$email_address = sanitize_email($orders->get_billing_email());
	
	$callback_url = add_query_arg( 'wc-api', 'wc_nochexapppay', home_url( '/' ) );
	$success_url = $this->get_return_url( $orders ) . "&finished=1&";
	
	/* clean urls - # added from payment page */
	$success_url_clean = esc_url( $success_url );
	$callback_url_clean = esc_url( $callback_url );

			/* oppwa */
			
	$url = "https://eu-prod.oppwa.com/v1/checkouts";
	$data = "entityId=".$this->get_option('entityId')."" .
                "&amount=".$orders->get_total()."" . 
                "&currency=GBP" . 
                "&paymentType=DB" .
                "&customer.email=".$email_address."" .
                "&customer.givenName=".$billing_first_name."" .
                "&customer.surname=".$billing_last_name ."" .
                "&billing.street1=".$billing_address_line_1 ."" .
                "&billing.city=".$billing_city."" .
                "&billing.postcode=".$billing_postcode . "" .
                "&merchantTransactionId=". $order_id . "" .
                "&cart.items[0].name=".$description."" .
                "&cart.items[0].productUrl=".$callback_url ."" .
                "&billing.country=GB";
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization:Bearer '.$this->get_option('accessToken').'')); 
	curl_setopt($ch, CURLOPT_POST, 1);
	curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);// this should be set to true in production
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	$responseData = curl_exec($ch);
	if(curl_errno($ch)) {
		return curl_error($ch);
	}
	curl_close($ch); 
	
	$responseData = json_decode($responseData);

		//print_R($responseData);
	if ($responseData->result->code == "000.200.100") {	
	
	/* Nochex Payment Form - Fields & Values */
	$displayForm = '<style>.wc-block-order-confirmation-status, #loader{display:none!important}</style>
	<script src="https://eu-prod.oppwa.com/v1/paymentWidgets.js?checkoutId='.$responseData->id.'"></script>
	<form action="'.$success_url.'" class="paymentWidgets" data-brands="APPLEPAY"></form>
	<style>
	apple-pay-button {
	--apple-pay-button-width: 100%;
	--apple-pay-button-height: 40px;
	--apple-pay-button-border-radius: 5px;
	--apple-pay-button-padding: 5px 0px;
	}
</style>
	<script>
	var wpwlOptions = {
  applePay: {
	buttonStyle: "white-outline",
	buttonSource: "js",
	supportedNetworks: ["masterCard", "visa"],
    total: { label: "' . $this->get_option("merchantName") . '"}
  }
}</script>
</div>';		
			
	} else {		
			// Show Generic Message		
			$displayForm = "<p style=\"color:red; font-weight:bold;\">There was an issue, please try again later or refresh the page</p>";
	}
	// Debug - Features
	return $displayForm;	
	}

    /**
    * Process the payment and return the result
    **/
    function process_payment( $order_id ) {
    	global $woocommerce;
    	
		$order = new WC_Order( $order_id );
		
		return array(					
			'result' 	=> 'success',					
			'redirect'	=> $this->get_return_url( $order ) . "&finished=0"			
		);

		$this->debug_log("return url: " . $this->get_return_url( $order ));
    }
	/**
	 * Perform Automatic Payment Confirmation (APC)
	 *
	 * @access public
	 * @return void
	 */
	function apc() {
		global $woocommerce;
		
		$this->debug_log("APC - APC / Callback script to update orders - Begin");	
		if($_POST) {
			$this->apc = include 'includes/class-wc-nochex-apccallback.php';
		}	
	}

}


	/**
 	* Add the Gateway to WooCommerce
 	**/
	function woocommerce_add_nochex_gateway($methods) {
		$methods[] = 'wc_nochexapppay';
		return $methods;
	}

	add_filter('woocommerce_payment_gateways', 'woocommerce_add_nochex_gateway' );
}

}