@props(['title' => null, 'preheader' => null, 'footerNote' => null])
@include('emails.layout', ['title' => $title, 'preheader' => $preheader, 'footerNote' => $footerNote, 'slot' => $slot])
