<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BandhanHub Matrimony')</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f6f9; font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f4f6f9; padding: 30px 10px;">
        <tr>
            <td align="center">
                <!-- Main Container -->
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
                    
                    <!-- Header -->
                    <tr>
                        <td align="center" style="background: linear-gradient(135deg, #7A1315 0%, #4A080A 100%); padding: 30px 20px; text-align: center;">
                            <h1 style="color: #D4AF37; margin: 0; font-size: 28px; font-weight: 700; letter-spacing: 1px; font-family: 'Georgia', serif;">
                                BandhanHub
                            </h1>
                            <p style="color: #F8F9FA; margin: 5px 0 0 0; font-size: 13px; font-weight: 300; letter-spacing: 0.5px;">
                                Premium Indian Matrimony Services
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 35px 30px; color: #333333; line-height: 1.6; font-size: 15px;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #FAF6F0; padding: 25px 30px; border-top: 1px solid #EAE0D5; text-align: center; font-size: 12px; color: #777777;">
                            <p style="margin: 0 0 8px 0; color: #7A1315; font-weight: 600; font-size: 14px;">
                                BandhanHub Matrimony
                            </p>
                            <p style="margin: 0 0 10px 0;">
                                Connecting Hearts, Creating Lifelong Lifepartners.
                            </p>
                            <p style="margin: 0 0 12px 0; color: #888888;">
                                Need assistance? Email us at <a href="mailto:info@bandhanhub.in" style="color: #7A1315; text-decoration: underline;">info@bandhanhub.in</a>
                            </p>
                            <p style="margin: 0; color: #AAAAAA; font-size: 11px;">
                                &copy; {{ date('Y') }} BandhanHub. All rights reserved.
                            </p>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
