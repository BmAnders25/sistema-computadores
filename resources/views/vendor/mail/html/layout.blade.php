<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<title>S.R.C. · Universidad de Pamplona</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.inner-body {
width: 100% !important;
}

.footer {
width: 100% !important;
}
}

@media only screen and (max-width: 500px) {
.button {
width: 100% !important;
}
}
</style>
</head>
<body style="margin:0;padding:0;background-color:#f5f6f8;color:#212529;font-family:Arial,Helvetica,sans-serif;">

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#F5F6F8" style="width:100%;background-color:#f5f6f8;">
<tr>
<td align="center">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation">
{{ $header ?? '' }}

<!-- Email Body -->
<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="padding:0 12px;border:0;">
<table class="inner-body" align="center" width="560" cellpadding="0" cellspacing="0" role="presentation" bgcolor="#FFFFFF" style="width:100%;max-width:560px;background-color:#FFFFFF;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 12px 30px rgba(31,41,55,.08);">
<!-- Body content -->
<tr>
<td class="content-cell" style="padding:30px;background-color:#ffffff;color:#26313f;font-family:Arial,Helvetica,sans-serif;">
{{ Illuminate\Mail\Markdown::parse($slot) }}

{{ $subcopy ?? '' }}
</td>
</tr>
</table>
</td>
</tr>

{{ $footer ?? '' }}
</table>
</td>
</tr>
</table>
</body>
</html>
