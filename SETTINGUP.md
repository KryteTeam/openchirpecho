![chirpecho-logo](assets/chlogo.png)

[back to readme](README.md)

# setting up your own chirpecho instance
1. git clone the repo  
2. create a folder in /etc/ called chirpecho  
3. in that chirpecho folder create a file called server.json  
4. paste this into the file:  
```json
{
	"ip": "localhost",
	"user": "root",
	"pass": "",
	"db": "chirpecho"
}
```
5. change the credentials to your mysql server's  
6. now all you have to do is start a web server in /api/ and that's it!  