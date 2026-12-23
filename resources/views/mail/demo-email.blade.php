<x-mail::message>
# The Email Service works

Someone signed in with this address pressed "Email me" on the demo page at {{ $sentAt }}.

<x-mail::button :url="config('app.url')">
Open the demo
</x-mail::button>
</x-mail::message>
