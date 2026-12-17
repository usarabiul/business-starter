@php($inquiry = $datas['inquiry'])
@php($forAdmin = $datas['forAdmin'] ?? true)
<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>{{$inquiry->typeName()}} - {{general()->title}}</title>
    </head>
    <body style="margin: 0; background: #f4f5f7; font-family: Arial, sans-serif; color: #333;">
        <div style="max-width: 620px; margin: 24px auto; background: #fff; border-radius: 10px; overflow: hidden; border: 1px solid #e6e8ec;">
            <div style="padding: 20px; text-align: center; border-bottom: 1px solid #eee;">
                <img src="{{URL::asset(general()->logo())}}" style="max-width: 160px;" alt="{{general()->title}}" />
                @if($forAdmin)
                <h2 style="margin: 12px 0 0; font-size: 20px;">New {{$inquiry->typeName()}} Request</h2>
                @else
                <h2 style="margin: 12px 0 0; font-size: 20px;">Thank you, {{$inquiry->name}}!</h2>
                <p style="margin: 8px 0 0; color: #666;">We received your request and will contact you soon. Here is a copy:</p>
                @endif
            </div>
            <div style="padding: 20px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    @php($rows = array_filter([
                        'Name' => $inquiry->name,
                        'Email' => $inquiry->email,
                        'Mobile' => $inquiry->mobile,
                        'Subject' => $inquiry->subject,
                        'For' => $inquiry->post ? $inquiry->post->name : null,
                    ]))
                    @foreach($rows as $label => $value)
                    <tr>
                        <th style="text-align: left; width: 140px; padding: 8px; border-bottom: 1px solid #f0f0f0; color: #777;">{{$label}}</th>
                        <td style="padding: 8px; border-bottom: 1px solid #f0f0f0;">{{$value}}</td>
                    </tr>
                    @endforeach
                    @foreach($inquiry->extraFields() as $row)
                    <tr>
                        <th style="text-align: left; padding: 8px; border-bottom: 1px solid #f0f0f0; color: #777;">{{$row['label']}}</th>
                        <td style="padding: 8px; border-bottom: 1px solid #f0f0f0;">{{$row['value']}}</td>
                    </tr>
                    @endforeach
                </table>
                @if($inquiry->message)
                <div style="margin-top: 16px; background: #f7f8fa; border-radius: 8px; padding: 12px; font-size: 14px; line-height: 1.5;">
                    {!! nl2br(e($inquiry->message)) !!}
                </div>
                @endif
                @if($forAdmin)
                <p style="text-align: center; margin: 22px 0 4px;">
                    <a href="{{route('admin.inquiriesAction',['view',$inquiry->id])}}" style="background: #28a745; color: #fff; padding: 10px 22px; border-radius: 6px; text-decoration: none; display: inline-block;">View in Admin</a>
                </p>
                @endif
            </div>
            <div style="padding: 12px; text-align: center; font-size: 12px; color: #999; background: #fafafa;">
                {{general()->title}} · {{$inquiry->created_at->format('d M Y, h:i A')}}
            </div>
        </div>
    </body>
</html>
