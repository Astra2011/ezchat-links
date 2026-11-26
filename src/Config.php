<?php
declare(strict_types=1);

namespace EzChat\Links;

/**
 * 全局配置。
 *
 * 部署时只需修改本文件与 public/index.php 里的 SITE_HOST 判断。
 * 所有深链都走自有应用协议 srv://，与安卓端 AndroidManifest.xml
 * 注册的 <data android:scheme="srv" /> 一致。
 */
final class Config
{
    /** 对外提供短链的域名（不含 www，不含 scheme）。 */
    public const SITE_HOST = 'ezchat.im';

    /** 应用协议，与手机端 manifest 注册的 scheme 一致。 */
    public const APP_SCHEME = 'srv';

    /** 品牌名。 */
    public const BRAND = 'EzChat';

    /**
     * 服务端不支持的深链类型。
     *
     * 这些类型即使生成落地页，App 打开后也会因为后端缺少对应 RPC
     * 而失败，因此统一返回 404，不做无效适配。
     *
     * 依据 telegramserver/gramsrv/internal/rpc 实际注册的 SemanticMethod：
     * 未实现 payments.getPaymentForm / messages.sendStars * / account.resolveBusinessChatLink
     * 之外的 TON、Star Gift、Premium、Passport 等能力。
     */
    public const UNSUPPORTED_PREFIXES = [
        'invoice',          // 支付发票：无 payments.getPaymentForm
        'stars_topup',      // Star 充值：无 payments.sendStarsForm
        'nft',              // TON 礼物：无 payments.getStarGifts
        'stargift_auction', // Star Gift 拍卖
        'stargift_preview',
        'auction',
        'boost',            // 频道推广：无相应 RPC
        'premium_offer',    // Premium：无 premium 能力
        'passport',         // KYC：无 passport 授权
        'secureid',
    ];

    /** 应用商店 / 官网下载页，未配置时落地页只显示提示文字。 */
    public const DOWNLOAD_URL = '';
}
