<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../app/helpers/SocialPublishingCapability.php';
function adapterCheck(bool$ok,string$message): void {if(!$ok)throw new RuntimeException($message);}
$base=['status'=>'Connected','last_validated_at'=>'2026-09-05 00:00:00'];
adapterCheck(SocialPublishingCapability::canPublish($base+['provider'=>'linkedin','scopes_json'=>'["w_member_social"]']),'LinkedIn publish scope');
adapterCheck(!SocialPublishingCapability::canPublish($base+['provider'=>'linkedin','scopes_json'=>'["openid"]']),'LinkedIn missing scope');
adapterCheck(!SocialPublishingCapability::canPublish($base+['provider'=>'linkedin','scopes_json'=>'["w_member_social"]','token_expires_at'=>'2000-01-01 00:00:00']),'Expired LinkedIn token must not be publishable');
adapterCheck(!SocialPublishingCapability::canPublish(array_merge($base,['provider'=>'linkedin','scopes_json'=>'["w_member_social"]','status'=>'Revoked'])),'Revoked LinkedIn connection must not be publishable');
adapterCheck(SocialPublishingCapability::canPublish($base+['provider'=>'facebook','scopes_json'=>'["pages_manage_posts"]']),'Facebook page publish scope');
adapterCheck(SocialPublishingCapability::canPublish($base+['provider'=>'instagram','scopes_json'=>'["instagram_content_publish"]']),'Instagram publish scope');
adapterCheck(!SocialPublishingCapability::canPublish($base+['provider'=>'instagram','scopes_json'=>'["instagram_basic"]']),'Instagram read-only scope must not be publishable');
adapterCheck(SocialPublishingCapability::canPublish($base+['provider'=>'youtube','scopes_json'=>'["https://www.googleapis.com/auth/youtube.upload"]']),'YouTube upload scope');
adapterCheck(!SocialPublishingCapability::canPublish($base+['provider'=>'tiktok','scopes_json'=>'["video.publish"]']),'TikTok must remain gated');
$publisher=file_get_contents(__DIR__.'/../app/helpers/SocialPublisherService.php');
$networkPublisher=file_get_contents(__DIR__.'/../app/helpers/NetworkPublisherService.php');
$collector=file_get_contents(__DIR__.'/../app/helpers/SocialMetricsCollectorService.php');
$socialModel=file_get_contents(__DIR__.'/../app/models/SocialPublishingModel.php');
$destinationView=file_get_contents(__DIR__.'/../app/views/social-publishing/destinations.php');
foreach(["'linkedin'=>NetworkPublisherService::publish",'YOUTUBE_PRIVACY_STATUS','upload/youtube/v3/videos','CURLOPT_READFUNCTION','Content-Range: bytes ']as$needle)adapterCheck(str_contains($publisher.$networkPublisher,$needle),'Publisher missing '.$needle);
foreach(['collectLinkedIn','collectYouTube','collectTikTok','viewCount','reactionSummaries','view_count']as$needle)adapterCheck(str_contains($collector,$needle),'Collector missing '.$needle);
foreach(['image/jpeg','image_url','instagram_content_publish']as$needle)adapterCheck(str_contains($publisher.$socialModel,$needle),'Instagram image publishing guard missing '.$needle);
adapterCheck(str_contains($networkPublisher,'LinkedIn est activé pour les publications texte.'),'LinkedIn media limitation must be visible in the adapter');
adapterCheck(str_contains($destinationView,'SocialPublishingCapability::canPublish($c)'),'Destination readiness must use the same capability gate as composition');
echo "OK: LinkedIn/YouTube publishing gates and LinkedIn/YouTube/TikTok collectors.\n";
