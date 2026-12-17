<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/******************************
 * Site settings, one row per setting (key = value).
 *
 * Column:
 * id     =bigint(20):None,
 * key    =varchar(100):unique,
 * value  =longtext():null,
 *
 * Read / write through general() (App\Support\Settings), not this model:
 *   general()->title, general()->login_otp
 *   general()->fill($r->only('title','mobile'))->save();
 *
 * Keys in use: title, subtitle, website, logo, favicon, banner, mobile, mobile_two, email, email_two,
 * address_one, address_two, postal_address, meta_keyword, meta_description, meta_author, meta_title,
 * script_head, script_body, copyright_text, currency, currency_decimal, currency_position, theme, adminTheme, balance,
 * mail_driver, mail_host, mail_port, mail_username, mail_password, mail_encryption, mail_from_name, mail_from_address, mail_status,
 * sms_username, sms_password, sms_senderid, sms_url_masking, sms_url_nonmasking, sms_type, sms_status,
 * fb_app_id, fb_app_secret, fb_app_redirect_url, tw_app_id, tw_app_secret, tw_app_redirect_url,
 * google_client_id, google_client_secret, google_client_redirect_url,
 * facebook_link, twitter_link, instagram_link, linkedin_link, pinterest_link, youtube_link, whatsapp_link, messanger_link,
 * login_status, register_status, forgot_password_status, login_otp, register_otp, google_login, facebook_login, twitter_login,
 * notifications_seen
 ******************************/
class General extends Model
{
    public $timestamps = false;

    protected $fillable = ['key', 'value'];
}
